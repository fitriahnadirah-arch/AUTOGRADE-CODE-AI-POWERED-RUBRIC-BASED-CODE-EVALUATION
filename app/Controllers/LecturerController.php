<?php

namespace App\Controllers;

use App\Models\SubmissionModel;
use App\Models\StudentModel;
use App\Models\SessionModel;
use App\Models\AssessmentModel;
use App\Models\TestCaseModel;
use App\Models\RubricModel;
use App\Models\CourseModel;
use App\Models\GradeModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Dompdf\Dompdf;
use App\Libraries\AiGradingService;
use Smalot\PdfParser\Parser;

helper('pdf');

class LecturerController extends BaseController
{
    protected $sessionModel;
    protected $studentModel;
    protected $db;

    public function __construct()
    {
        $this->sessionModel = new SessionModel();
        $this->studentModel = new StudentModel();
        $this->db           = \Config\Database::connect();
    }

    // Dashboard
    public function dashboard()
    {
        $lecturerId = session('id');

        $builder = $this->db->table('course_lecturer_class clc')
            ->select('clc.id AS course_assignment_id, ac.*, c.class_name')
            ->join('admin_courses ac', 'ac.id = clc.course_id')
            ->join('classes c', 'c.id = clc.class_id')
            ->where('clc.lecturer_id', $lecturerId);

        $courses = $builder->get()->getResultArray();

        return view('lecturer/dashboard', [
            'courses' => $courses
        ]);
    }

    // My Courses
    public function courses()
    {
        $lecturerId = session('id');
        $activeSession = $this->sessionModel->getActiveSession();

        $builder = $this->db->table('course_lecturer_class clc')
            ->select('clc.id AS course_assignment_id, admin_courses.*, classes.id AS class_id, classes.class_name')
            ->join('admin_courses', 'admin_courses.id = clc.course_id')
            ->join('classes', 'classes.id = clc.class_id')
            ->where('clc.lecturer_id', $lecturerId);

        $results = $builder->get()->getResultArray();

        $myCourses = [];
        foreach ($results as $row) {
            $courseId = $row['id'];
            if (!isset($myCourses[$courseId])) {
                $myCourses[$courseId] = [
                    'course_assignment_id' => $row['course_assignment_id'],
                    'id' => $row['id'],
                    'course_name' => $row['course_name'],
                    'course_code' => $row['course_code'],
                    'semester' => $row['semester'],
                    'credit_hour' => $row['credit_hour'],
                    'classes' => []
                ];
            }
            $myCourses[$courseId]['classes'][] = [
                'id' => $row['class_id'],
                'class_name' => $row['class_name']
            ];
        }

        return view('lecturer/courses', [
            'myCourses' => array_values($myCourses),
            'activeSession' => $activeSession
        ]);
    }

    // Upload Students Excel
    public function uploadStudents($courseAssignmentId)
    {
        $classId = $this->request->getPost('class_id');
        $file = $this->request->getFile('student_excel');

        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'Invalid file uploaded.');
        }

        try {
            $spreadsheet = IOFactory::load($file->getTempName());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                $studentId   = trim($row[0] ?? '');
                $studentName = trim($row[1] ?? '');
                if (empty($studentId) || empty($studentName)) continue;

                $studentData = [
                    'student_id'   => $studentId,
                    'student_name' => $studentName,
                    'course_id'    => $courseAssignmentId,
                    'class_id'     => $classId,
                ];

                $existing = $this->studentModel
                    ->where('student_id', $studentId)
                    ->where('course_id', $courseAssignmentId)
                    ->where('class_id', $classId)
                    ->first();

                if ($existing) {
                    $this->studentModel->update($existing['id'], $studentData);
                } else {
                    $this->studentModel->insert($studentData);
                }
            }

            return redirect()->back()->with('success', 'Students uploaded successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    // Upload assignment file view
    public function uploadFile($courseAssignmentId)
    {
        $lecturerId = session('id');

        $course = $this->db->table('course_lecturer_class clc')
            ->select('clc.id AS course_assignment_id, ac.*, c.class_name')
            ->join('admin_courses ac', 'ac.id = clc.course_id')
            ->join('classes c', 'c.id = clc.class_id')
            ->where('clc.lecturer_id', $lecturerId)
            ->where('clc.id', $courseAssignmentId)
            ->get()
            ->getRowArray();

        if (!$course) {
            return redirect()->back()->with('error', 'Course not found.');
        }

        $assessments = (new AssessmentModel())
            ->where('course_id', $course['course_assignment_id'])
            ->findAll();

        return view('lecturer/upload_file', [
            'course' => $course,
            'assessments' => $assessments
        ]);
    }

    // AJAX: Get students by course
    public function getStudentsByCourse($courseAssignmentId)
    {
        $studentModel = new StudentModel();
        $students = $studentModel->where('course_id', $courseAssignmentId)->findAll();
        return $this->response->setJSON($students);
    }

    // Save uploaded assignment file (robust OCR)
    public function saveFile()
    {
        $file = $this->request->getFile('filename');

        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'Invalid file upload.');
        }

        $courseId     = $this->request->getPost('course_id');
        $assessmentId = $this->request->getPost('assessment_id');
        $studentIds   = $this->request->getPost('student_id');

        $allowedExtensions = ['pdf', 'java', 'py', 'cpp', 'c', 'txt'];
        $ext = strtolower($file->getClientExtension());
        if (!in_array($ext, $allowedExtensions)) {
            return redirect()->back()->with('error', 'Unsupported file type.');
        }

        $submissionModel = new \App\Models\SubmissionModel();
        $uploadDir = WRITEPATH . 'uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);

        $pdfPath = $uploadDir . $newName;
        $textExtracted = '';
        $imagePaths = [];

        if ($ext === 'pdf') {
            $pdftoppmExe  = '"C:\\Program Files\\Release-25.07.0-0\\poppler-25.07.0\\Library\\bin\\pdftoppm.exe"';
            $tesseractExe = '"C:\\Program Files\\Tesseract-OCR\\tesseract.exe"';

            $outputDir = WRITEPATH . 'uploads/pdf_images/';
            if (!is_dir($outputDir)) mkdir($outputDir, 0755, true);

            try {
                $parser = new \Smalot\PdfParser\Parser();
                $pdf = $parser->parseFile($pdfPath);
                $pages = $pdf->getPages();
                $pageCount = count($pages);

                for ($i = 0; $i < $pageCount; $i++) {
                    $pageText = trim($pages[$i]->getText());
                    if (!empty($pageText)) {
                        $textExtracted .= $pageText . "\n";
                    }

                    $pageOutput = $outputDir . 'page_' . $assessmentId . '_' . ($i + 1);
                    $cmd = $pdftoppmExe . ' -f ' . ($i + 1) . ' -l ' . ($i + 1) . ' -r 300 -png ' .
                        escapeshellarg($pdfPath) . ' ' . escapeshellarg($pageOutput) . ' 2>&1';
                    @exec($cmd);

                    $pageImgs = glob($pageOutput . '-*.png') ?: glob($pageOutput . '.png');
                    sort($pageImgs);

                    foreach ($pageImgs as $img) {
                        if (!is_file($img)) continue;
                        $imagePaths[] = $img;

                        $cmdOcr = $tesseractExe . ' ' . escapeshellarg($img) . ' stdout -l eng --psm 6 --oem 3 2>&1';
                        $ocrOut = @shell_exec($cmdOcr);

                        if (!empty(trim($ocrOut))) {
                            $textExtracted .= "\n" . trim($ocrOut) . "\n";
                        }
                    }
                }

                // cleanup
                $textExtracted = preg_replace("/[ \t]+/", ' ', $textExtracted);
                $textExtracted = preg_replace("/\n{3,}/", "\n\n", $textExtracted);
                $textExtracted = str_replace(['“','”','‘','’'], ['"','"',"'", "'"], $textExtracted);
                $textExtracted = trim($textExtracted);

                if (strlen($textExtracted) > 50000)
                    $textExtracted = substr($textExtracted, 0, 50000) . "\n\n[Truncated for size limit]";

                if (strlen(trim($textExtracted)) < 30)
                    $textExtracted = "[⚠️ No readable text detected (image-only PDF or OCR failed).]\n\n" . $textExtracted;

            } catch (\Throwable $e) {
                log_message('error', '[OCR DEBUG] ' . $e->getMessage());
                $textExtracted = '⚠️ Error extracting PDF text: ' . $e->getMessage();
            }
        } else {
            $textExtracted = file_get_contents($pdfPath);
        }

        $submissionModel->insert([
            'lecturer_id'   => session()->get('id'),
            'course_id'     => $courseId,
            'assessment_id' => $assessmentId,
            'group_members' => json_encode($studentIds),
            'filename'      => $newName,
            'text_extracted'=> $textExtracted,
            'image_paths'   => json_encode($imagePaths),
            'uploaded_at'   => date('Y-m-d H:i:s'),
        ]);

        $msg = empty($imagePaths)
            ? 'File uploaded successfully (no images found).'
            : 'File uploaded successfully (text + OCR extracted sequentially with full-page scan).';

        return redirect()->back()->with('success', $msg);
    }

    // AI Evaluate
    public function aiEvaluate($submissionId)
    {
        $submissionModel = new SubmissionModel();
        $assessmentModel = new AssessmentModel();
        $rubricModel = new RubricModel();

        $submission = $submissionModel->find($submissionId);
        if (!$submission) {
            return redirect()->back()->with('error', 'Submission not found.');
        }

        $studentCode = $submission['text_extracted'] ?? '';
        if (empty($studentCode)) {
            $filePath = WRITEPATH . 'uploads/' . $submission['filename'];
            if (file_exists($filePath)) {
                $studentCode = file_get_contents($filePath);
            }
        }

        $assessment = $assessmentModel->find($submission['assessment_id']);
        if (!$assessment) {
            return redirect()->back()->with('error', 'Assessment not found.');
        }

        // Load rubric rows for that assessment
        $rubricRows = $rubricModel
            ->where('assessment_id', $submission['assessment_id'])
            ->findAll();

        if (empty($rubricRows)) {
            return redirect()->back()->with('error', 'No rubric found for this assessment.');
        }

        // Convert DB rows to consistent rubric array for AI:
        // Support both dedicated scale columns and 'scales' JSON created by Coordinator upload.
        $rubric = [];
        foreach ($rubricRows as $r) {
            $scales = [];
            if (!empty($r['scales'])) {
                // If stored as JSON string (Coordinator upload), decode it
                $decoded = json_decode($r['scales'], true);
                if (is_array($decoded)) {
                    // Normalize keys so AI prompt reads Scale 5..1 if present
                    foreach ($decoded as $k => $v) {
                        $scales[$k] = $v;
                    }
                }
            }

            // Also support legacy columns scale_5 .. scale_1
            for ($i = 5; $i >= 1; $i--) {
                $col = 'scale_' . $i;
                if (empty($scales["Scale {$i}"]) && isset($r[$col]) && $r[$col] !== null) {
                    $scales["Scale {$i}"] = $r[$col];
                }
            }

            // fallback: if no explicit weight column, try 'marks' or default to 1
            $weight = $r['weight'] ?? ($r['marks'] ?? 1);

            $rubric[] = [
                'criteria' => $r['criteria'],
                'weight'   => $weight,
                // flatten scales into scale_5..scale_1 keys for AiGradingService->formatRubricForPrompt()
                'scale_5' => $scales['Scale 5'] ?? $scales['4 – Excellent'] ?? $scales['4'] ?? ($r['scale_5'] ?? ''),
                'scale_4' => $scales['Scale 4'] ?? $scales['3 – Proficient'] ?? $scales['3'] ?? ($r['scale_4'] ?? ''),
                'scale_3' => $scales['Scale 3'] ?? $scales['2 – Developing'] ?? $scales['2'] ?? ($r['scale_3'] ?? ''),
                'scale_2' => $scales['Scale 2'] ?? $scales['1 – Beginning'] ?? $scales['1'] ?? ($r['scale_2'] ?? ''),
                'scale_1' => $scales['Scale 1'] ?? ($r['scale_1'] ?? ''),
            ];
        }

        // Call AiGradingService
        $gradingService = new \App\Libraries\AiGradingService();
        $result = $gradingService->gradeCode(
            $assessment['title'] ?? 'No question title provided',
            $rubric,
            $studentCode
        );

        // Prepare to save: ensure we persist criteria_scores separately if present
        $criteriaScoresToSave = null;
        if (isset($result['criteria_scores']) && is_array($result['criteria_scores'])) {
            $criteriaScoresToSave = $result['criteria_scores'];
        } else {
            // attempt to extract from ai_feedback if that contains JSON
            if (!empty($result['summary']) && is_string($result['summary'])) {
                // no-op; prefer to keep ai_feedback raw for manual check
            }
        }

        $submissionModel->update($submissionId, [
            'ai_score'    => $result['total_score'] ?? 0,
            'ai_feedback' => json_encode($result, JSON_PRETTY_PRINT),
            'criteria_scores' => $criteriaScoresToSave ? json_encode($criteriaScoresToSave, JSON_PRETTY_PRINT) : $submission['criteria_scores'] ?? null,
            'graded_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('success', 'AI Evaluation completed successfully!');
    }

    // View submissions
    public function codeEvaluation()
    {
        $builder = $this->db->table('submissions s')
            ->select('s.id, s.filename, s.uploaded_at, s.group_members, 
                      ac.course_code, ac.course_name, 
                      a.title as assessment_title')
            ->join('course_lecturer_class clc', 'clc.id = s.course_id')
            ->join('admin_courses ac', 'ac.id = clc.course_id')
            ->join('assessments a', 'a.id = s.assessment_id')
            ->orderBy('s.uploaded_at', 'DESC');

        $submissions = $builder->get()->getResultArray();

        foreach ($submissions as &$submission) {
            $submission['group_members'] = $this->mapStudentInfo($submission['group_members']);
        }

        return view('lecturer/code_evaluation', ['submissions' => $submissions]);
    }

    // Evaluate a single submission (testcases / execution)
    public function evaluateSubmission($submissionId)
    {
        $submissionModel = new SubmissionModel();
        $testcaseModel   = new TestCaseModel();
        $rubricModel     = new RubricModel();
        $gradeModel      = new GradeModel();

        $submission = $submissionModel->find($submissionId);
        if (!$submission) {
            return redirect()->back()->with('error', 'Submission not found.');
        }

        $assessmentId = $submission['assessment_id'];

        $testcases = $testcaseModel->where('assessment_id', $assessmentId)->findAll();
        $rubric    = $rubricModel->where('assessment_id', $assessmentId)->first();

        if (!$rubric || empty($testcases)) {
            return redirect()->back()->with('error', 'Rubric or testcases not defined.');
        }

        $filePath = WRITEPATH . 'uploads/' . $submission['filename'];
        if (!file_exists($filePath)) {
            return redirect()->back()->with('error', 'File not found.');
        }
        $code = file_get_contents($filePath);

        $executor = new \App\Libraries\CodeExecutor();
        $result   = $executor->runJava($code, array_map(fn($t) => [
            'input'    => $t['input'],
            'expected' => $t['expected_output']
        ], $testcases));

        $gradeModel->insert([
            'submission_id' => $submissionId,
            'score'         => $result['marks'],
            'feedback'      => json_encode($result['feedback']),
            'graded_at'     => date('Y-m-d H:i:s')
        ]);

        return redirect()->to('lecturer/reports')->with('success', 'Evaluation completed successfully.');
    }

    // Export to Excel
    public function exportExcel()
    {
        $submissions = $this->db->table('submissions s')
            ->select('s.id, s.filename, s.uploaded_at, s.group_members, 
                      ac.course_code, ac.course_name, 
                      a.title as assessment_title')
            ->join('course_lecturer_class clc', 'clc.id = s.course_id')
            ->join('admin_courses ac', 'ac.id = clc.course_id')
            ->join('assessments a', 'a.id = s.assessment_id')
            ->orderBy('s.uploaded_at', 'DESC')
            ->get()->getResultArray();

        foreach ($submissions as &$submission) {
            $submission['group_members'] = $this->mapStudentInfo($submission['group_members']);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Course');
        $sheet->setCellValue('B1', 'Assessment');
        $sheet->setCellValue('C1', 'Students');
        $sheet->setCellValue('D1', 'File');
        $sheet->setCellValue('E1', 'Uploaded At');

        $row = 2;
        foreach ($submissions as $sub) {
            $sheet->setCellValue("A{$row}", $sub['course_code'] . ' - ' . $sub['course_name']);
            $sheet->setCellValue("B{$row}", $sub['assessment_title']);
            $sheet->setCellValue("C{$row}", $sub['group_members']);
            $sheet->setCellValue("D{$row}", $sub['filename']);
            $sheet->setCellValue("E{$row}", $sub['uploaded_at']);
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'submissions.xlsx';

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
    }

    // Reports
    public function reports()
    {
        $submissionModel = new \App\Models\SubmissionModel();
        $assessmentModel = new \App\Models\AssessmentModel();
        $courseModel = new \App\Models\AdminCourseModel();
        $studentModel = new \App\Models\StudentModel();

        $submissions = $submissionModel
            ->select('submissions.*, admin_courses.course_name, admin_courses.course_code, assessments.title AS assessment_title')
            ->join('assessments', 'assessments.id = submissions.assessment_id')
            ->join('courses', 'courses.id = submissions.course_id')
            ->join('admin_courses', 'admin_courses.id = courses.course_id')
            ->orderBy('submissions.uploaded_at', 'DESC')
            ->findAll();

        foreach ($submissions as &$s) {
            $members = json_decode($s['group_members'], true);
            if (is_array($members)) {
                $names = [];
                foreach ($members as $mId) {
                    $student = $studentModel->find($mId);
                    if ($student) {
                        $names[] = $student['student_name'] . ' (' . $student['student_id'] . ')';
                    }
                }
                $s['group_members'] = implode(', ', $names);
            }
        }

        return view('lecturer/reports', ['submissions' => $submissions]);
    }

    // Edit a single submission
    public function editSingleSubmission($id)
    {
        $submissionModel = new \App\Models\SubmissionModel();
        $rubricModel     = new \App\Models\RubricModel();
        $studentModel    = new \App\Models\StudentModel();

        $submission = $submissionModel->find($id);
        if (!$submission) {
            return redirect()->back()->with('error', 'Submission not found.');
        }

        // Tukar ID pelajar ke nama
        $studentNames = [];
        $members = json_decode($submission['group_members'], true);
        if (is_array($members)) {
            foreach ($members as $sid) {
                $student = $studentModel->find($sid);
                if ($student) {
                    $studentNames[] = $student['student_name'] . ' (' . $student['student_id'] . ')';
                }
            }
        }
        $submission['group_members'] = implode(', ', $studentNames);

        // Cuba ambil rubric dari DB
        $rubricRows = $rubricModel
            ->where('assessment_id', $submission['assessment_id'])
            ->orderBy('id', 'ASC')
            ->findAll();

        // Decode scales JSON jadi scale_1 .. scale_5
        foreach ($rubricRows as &$r) {
            $scales = json_decode($r['scales'] ?? '{}', true);

            // Normalise key (bila JSON ada "4 – Excellent", "3 – Proficient", dsb)
            $r['scale_5'] = $scales['5 – Excellent'] ?? $scales['4 – Excellent'] ?? '-';
            $r['scale_4'] = $scales['4 – Proficient'] ?? $scales['3 – Proficient'] ?? '-';
            $r['scale_3'] = $scales['3 – Developing'] ?? $scales['2 – Developing'] ?? '-';
            $r['scale_2'] = $scales['2 – Beginning'] ?? $scales['1 – Beginning'] ?? '-';
            $r['scale_1'] = $scales['1 – Poor'] ?? '-';

            $r['weight'] = $r['marks'] ?? 10; // default weight
            $r['student_score'] = ''; // default kosong
        }
        unset($r);

        // Fallback kalau rubric DB kosong – guna AI feedback
        if (empty($rubricRows) && !empty($submission['ai_feedback'])) {
            $decoded = json_decode($submission['ai_feedback'], true);
            if (isset($decoded['criteria_scores']) && is_array($decoded['criteria_scores'])) {
                foreach ($decoded['criteria_scores'] as $criteria => $info) {
                    $rubricRows[] = [
                        'criteria'       => $criteria,
                        'weight'         => 10,
                        'scale_5'        => 'Excellent',
                        'scale_4'        => 'Good',
                        'scale_3'        => 'Fair',
                        'scale_2'        => 'Weak',
                        'scale_1'        => 'Poor',
                        'student_score'  => $info['raw_score'] ?? '',
                        'comment'        => $info['comment'] ?? '',
                    ];
                }
            }
        }

        return view('lecturer/edit_single_submission', [
            'submission' => $submission,
            'rubricRows' => $rubricRows
        ]);
    }

    // Export to PDF
    public function exportAssessmentPDF($assessmentId)
    {
        $grades = $this->db->table('submissions s')
            ->select('s.id, s.ai_score as score, s.ai_feedback as feedback, s.criteria_scores, s.graded_at,
                    s.group_members, s.filename,
                    ac.course_code, ac.course_name,
                    a.id as assessment_id, a.title as assessment_title')
            ->join('course_lecturer_class clc', 'clc.id = s.course_id')
            ->join('admin_courses ac', 'ac.id = clc.course_id')
            ->join('assessments a', 'a.id = s.assessment_id')
            ->where('s.assessment_id', $assessmentId)
            ->orderBy('s.graded_at', 'DESC')
            ->get()->getResultArray();

        foreach ($grades as &$g) {
            $g['group_members'] = $this->mapStudentInfo($g['group_members']);

            // Decode JSON scores
            $criteriaScores = json_decode($g['criteria_scores'] ?? '[]', true);
            if (!is_array($criteriaScores)) $criteriaScores = [];

            // Fetch rubric rows for this assessment
            $rubric = $this->db->table('rubrics')
                ->where('assessment_id', $g['assessment_id'])
                ->get()->getResultArray();

            // Prevent missing keys (weight, scales)
            foreach ($rubric as &$r) {
                $criteria = $r['criteria'] ?? 'Unnamed Criteria';
                $r['weight'] = $r['weight'] ?? 1;
                $r['student_score'] = $criteriaScores[$criteria] ?? '-';

                for ($i = 1; $i <= 5; $i++) {
                    $key = 'scale_' . $i;
                    if (!isset($r[$key])) {
                        $r[$key] = '';
                    }
                }
            }

            $g['rubric'] = $rubric;
        }

        $html = view('lecturer/reports_pdf', [
            'grades' => $grades,
            'single' => false
        ]);

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'assessment_report_' . $assessmentId . '.pdf';
        $dompdf->stream($filename, ["Attachment" => false]);
    }

    // Save edited marks (from edit_single_submission form)
    public function saveEditedMarks()
{
    $submissionModel = new \App\Models\SubmissionModel();
    $submissionId = $this->request->getPost('submission_id');
    $rubricRowsPosted = $this->request->getPost('rubric');
    $finalFeedback = $this->request->getPost('final_feedback');
    $finalScoreInput = $this->request->getPost('final_score');

    if (!$submissionId || !is_array($rubricRowsPosted)) {
        return redirect()->back()->with('error', 'Invalid rubric data.');
    }

    $totalWeighted = 0.0;
    $totalWeight = 0.0;
    $criteriaScores = [];

    foreach ($rubricRowsPosted as $row) {
        $criteria = $row['criteria'] ?? 'Unnamed';
        $weight = isset($row['weight']) ? floatval($row['weight']) : 1.0;
        $score = isset($row['student_score']) && is_numeric($row['student_score']) ? floatval($row['student_score']) : 0.0;

        $totalWeighted += ($score / 5.0) * $weight;
        $totalWeight += $weight;

        $criteriaScores[$criteria] = [
            'raw_score' => $score,
            'weighted_score' => $weight > 0 ? round(($score / 5.0) * $weight, 2) : 0,
            'comment' => ''
        ];
    }

    $finalScore = $totalWeight > 0 ? round(($totalWeighted / $totalWeight) * 100, 2) : 0.0;

    // If lecturer overrides
    if (is_numeric($finalScoreInput)) {
        $finalScore = round(floatval($finalScoreInput), 2);
    }

    $submissionModel->update($submissionId, [
        'criteria_scores' => json_encode($criteriaScores, JSON_PRETTY_PRINT),
        'ai_score' => $finalScore,
        'ai_feedback' => $finalFeedback,
        'graded_at' => date('Y-m-d H:i:s')
    ]);

    return redirect()->back()->with('success', 'Final marks saved successfully!');
}

    public function exportSingleReportPDF($submissionId)
    {
        $submissionModel = new \App\Models\SubmissionModel();
        $rubricModel = new \App\Models\RubricModel();
        $studentModel = new \App\Models\StudentModel();

        $submission = $submissionModel
            ->select('submissions.*, assessments.title AS assessment_title, admin_courses.course_name, admin_courses.course_code')
            ->join('assessments', 'assessments.id = submissions.assessment_id')
            ->join('courses', 'courses.id = submissions.course_id')
            ->join('admin_courses', 'admin_courses.id = courses.course_id')
            ->find($submissionId);

        if (!$submission) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException("Submission not found");
        }

        $rubricRows = $rubricModel
            ->where('assessment_id', $submission['assessment_id'])
            ->orderBy('id', 'ASC')
            ->findAll();

        $members = json_decode($submission['group_members'], true);
        $names = [];
        if (is_array($members)) {
            foreach ($members as $mId) {
                $student = $studentModel->find($mId);
                if ($student) {
                    $names[] = $student['student_name'] . ' (' . $student['student_id'] . ')';
                }
            }
        }
        $studentNames = implode(', ', $names);

        $html = view('lecturer/pdf_single_report', [
            'submission' => $submission,
            'rubricRows' => $rubricRows,
            'studentNames' => $studentNames
        ]);

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('Report_' . $submissionId . '.pdf', ['Attachment' => false]);
    }

    private function mapStudentInfo($groupMembers)
    {
        if (empty($groupMembers)) {
            return 'No students';
        }

        $decoded = json_decode($groupMembers, true);
        if (!is_array($decoded)) {
            return $groupMembers;
        }

        $studentModel = new \App\Models\StudentModel();
        $names = [];

        foreach ($decoded as $studentId) {
            $student = $studentModel->where('id', $studentId)->first();
            if ($student) {
                $names[] = "{$student['student_id']} - {$student['student_name']}";
            } else {
                $names[] = "Unknown (ID: {$studentId})";
            }
        }

        return implode(', ', $names);
    }
}
