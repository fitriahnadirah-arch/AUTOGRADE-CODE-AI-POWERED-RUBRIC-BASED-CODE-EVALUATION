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
                $studentId   = trim($row[0]);
                $studentName = trim($row[1]);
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

    // Save uploaded assignment file (with robust OCR)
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
            return redirect()->back()->with('error', 'Unsupported file type. Allowed: PDF, Java, Python, C/C++, TXT');
        }

        $submissionModel = new SubmissionModel();
        $uploadDir = WRITEPATH . 'uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);

        $textExtracted = '';
        $imagePaths = [];

        // If PDF: try text layer first, then extract images/pages -> OCR
        if ($ext === 'pdf') {
            try {
                $parser = new Parser();
                $pdf = $parser->parseFile($uploadDir . $newName);
                $textExtracted = trim($pdf->getText());

                $outputDir = WRITEPATH . 'uploads/pdf_images/';
                if (!is_dir($outputDir)) mkdir($outputDir, 0755, true);

                $pdfBase = $uploadDir . $newName;
                $outputPrefix = $outputDir . 'submission_' . $assessmentId . '_page';

                // --- Detect Poppler/Tesseract paths (adjust to your server if needed) ---
                // Option A: custom install locations (Windows example)
                $popplerBinPath = 'C:\\Program Files\\poppler\\Library\\bin'; // <-- edit if needed
                $tesseractPath = 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe'; // <-- edit if needed

                // If the poppler folder exists, use full executable path; otherwise assume in PATH
                $pdfimagesCmd = is_dir($popplerBinPath) ? escapeshellarg($popplerBinPath . DIRECTORY_SEPARATOR . 'pdfimages.exe') : 'pdfimages';
                $pdftoppmCmd  = is_dir($popplerBinPath) ? escapeshellarg($popplerBinPath . DIRECTORY_SEPARATOR . 'pdftoppm.exe')  : 'pdftoppm';
                $tesseractCmd = file_exists($tesseractPath) ? escapeshellarg($tesseractPath) : 'tesseract';

                // Add poppler & tesseract to PATH for this process (helpful on Windows)
                if (is_dir($popplerBinPath)) {
                    putenv('PATH=' . getenv('PATH') . PATH_SEPARATOR . $popplerBinPath);
                }
                if (file_exists($tesseractPath)) {
                    $tDir = dirname($tesseractPath);
                    putenv('PATH=' . getenv('PATH') . PATH_SEPARATOR . $tDir);
                }

                // Check if exec/shell_exec available
                if (!function_exists('shell_exec') && !function_exists('exec')) {
                    // can't run external commands
                    log_message('error', 'exec/shell_exec disabled in php.ini - OCR unavailable.');
                    if (empty($textExtracted)) {
                        $textExtracted = '[⚠️ OCR unavailable because exec/shell_exec disabled on server]';
                    }
                } else {
                    // Extract embedded images (if pdfimages available)
                    $embeddedImgs = [];
                    $out = [];
                    $ret = null;
                    @exec("$pdfimagesCmd -png " . escapeshellarg($pdfBase) . " " . escapeshellarg($outputDir . "embedded_") . " 2>&1", $out, $ret);
                    if ($ret === 0) {
                        $embeddedImgs = glob($outputDir . 'embedded_*.png') ?: [];
                    } else {
                        // try without full path (in case $pdfimagesCmd is 'pdfimages')
                        @exec("pdfimages -png " . escapeshellarg($pdfBase) . " " . escapeshellarg($outputDir . "embedded_") . " 2>&1", $out, $ret);
                        if ($ret === 0) {
                            $embeddedImgs = glob($outputDir . 'embedded_*.png') ?: [];
                        } else {
                            log_message('debug', 'pdfimages not available or failed: ' . implode("\n", $out));
                        }
                    }

                    // Convert pages to images using pdftoppm
                    $pageImgs = [];
                    $out = [];
                    $ret = null;
                    @exec("$pdftoppmCmd -png " . escapeshellarg($pdfBase) . " " . escapeshellarg($outputPrefix) . " 2>&1", $out, $ret);
                    if ($ret === 0) {
                        $pageImgs = glob($outputDir . 'submission_' . $assessmentId . '_page-*.png') ?: [];
                    } else {
                        @exec("pdftoppm -png " . escapeshellarg($pdfBase) . " " . escapeshellarg($outputPrefix) . " 2>&1", $out, $ret);
                        if ($ret === 0) {
                            $pageImgs = glob($outputDir . 'submission_' . $assessmentId . '_page-*.png') ?: [];
                        } else {
                            log_message('debug', 'pdftoppm not available or failed: ' . implode("\n", $out));
                        }
                    }

                    sort($pageImgs);
                    $allImgs = array_unique(array_merge($embeddedImgs, $pageImgs));

                    // Run Tesseract on each image
                    foreach ($allImgs as $img) {
                        if (!is_file($img)) continue;
                        $imagePaths[] = $img;

                        // Build tesseract command robustly
                        $cmd = (strpos($tesseractCmd, 'tesseract') !== false ? $tesseractCmd : $tesseractCmd) .
                               ' ' . escapeshellarg($img) . ' stdout -l eng 2>&1';

                        $ocrText = null;
                        if (function_exists('shell_exec')) {
                            $ocrText = @shell_exec($cmd);
                        } elseif (function_exists('exec')) {
                            $out = [];
                            @exec($cmd, $out);
                            $ocrText = implode("\n", $out);
                        }

                        if (!empty($ocrText)) {
                            $ocrText = trim($ocrText);
                            // Append only if OCR yields something plausible
                            if (strlen($ocrText) > 0) {
                                $textExtracted .= "\n\n" . $ocrText;
                            }
                        } else {
                            log_message('debug', "Tesseract returned empty for image: {$img}");
                        }
                    }
                } // end exec available

                // Safety limit
                if (strlen($textExtracted) > 20000) {
                    $textExtracted = substr($textExtracted, 0, 20000) . "\n\n[Truncated...]";
                }

                // If after all attempts there's almost no text, append note
                if (strlen(trim($textExtracted)) < 30) {
                    $textExtracted = "[⚠️ No readable text detected. PDF might be image-only or OCR failed.]\n\n" . $textExtracted;
                }

            } catch (\Throwable $e) {
                log_message('error', 'PDF processing error: ' . $e->getMessage());
                $textExtracted = '⚠️ Error extracting PDF text: ' . $e->getMessage();
            }
        } else {
            // Non-PDF = plain source code
            $textExtracted = file_get_contents($uploadDir . $newName);
        }

        // Save submission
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

        return redirect()->back()->with('success', 'File uploaded and processed successfully!');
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

        $rubricRows = $rubricModel
            ->where('assessment_id', $submission['assessment_id'])
            ->findAll();

        if (empty($rubricRows)) {
            return redirect()->back()->with('error', 'No rubric found for this assessment.');
        }

        $rubric = [];
        foreach ($rubricRows as $r) {
            $rubric[] = [
                'criteria' => $r['criteria'],
                'weight'   => $r['weight'] ?? 1,
                'scale_5'  => $r['scale_5'] ?? '',
                'scale_4'  => $r['scale_4'] ?? '',
                'scale_3'  => $r['scale_3'] ?? '',
                'scale_2'  => $r['scale_2'] ?? '',
                'scale_1'  => $r['scale_1'] ?? ''
            ];
        }

        $gradingService = new AiGradingService();
        $result = $gradingService->gradeCode(
            $assessment['title'] ?? 'No question title provided',
            $rubric,
            $studentCode
        );

        $submissionModel->update($submissionId, [
            'ai_score'    => $result['total_score'] ?? 0,
            'ai_feedback' => json_encode($result, JSON_PRETTY_PRINT),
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

    // Evaluate a single submission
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
    public function editSingleSubmission($submissionId)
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

        $members = json_decode($submission['group_members'], true);
        if (is_array($members)) {
            $names = [];
            foreach ($members as $mId) {
                $student = $studentModel->find($mId);
                if ($student) {
                    $names[] = $student['student_name'] . ' (' . $student['student_id'] . ')';
                }
            }
            $submission['group_members'] = implode(', ', $names);
        }

        $rubricRows = $rubricModel
            ->where('assessment_id', $submission['assessment_id'])
            ->orderBy('id', 'ASC')
            ->findAll();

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

            $criteriaScores = json_decode($g['criteria_scores'] ?? '[]', true);
            if (!is_array($criteriaScores)) $criteriaScores = [];

            $rubric = $this->db->table('rubrics')
                ->where('assessment_id', $g['assessment_id'])
                ->get()->getResultArray();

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

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'assessment_report_' . $assessmentId . '.pdf';
        $dompdf->stream($filename, ["Attachment" => false]);
    }

    // Save edited marks
    public function saveEditedMarks()
    {
        $submissionModel = new \App\Models\SubmissionModel();

        $submissionId = $this->request->getPost('submission_id');
        $criteriaScores = $this->request->getPost('criteria_scores');
        $finalFeedback = $this->request->getPost('final_feedback');

        if ($submissionId && is_array($criteriaScores)) {
            $rubricRows = $this->db->table('rubrics')
                ->where('assessment_id', function($builder) use ($submissionId) {
                    $builder->select('assessment_id')->from('submissions')->where('id', $submissionId);
                })
                ->get()->getResultArray();

            $totalWeighted = 0;
            $totalWeight = 0;
            foreach ($rubricRows as $r) {
                $criteria = $r['criteria'];
                $weight = floatval($r['weight'] ?? 1);
                $score = floatval($criteriaScores[$criteria] ?? 0);
                $totalWeighted += $score * $weight;
                $totalWeight += $weight;
            }

            $finalScore = $totalWeight > 0 ? round($totalWeighted / $totalWeight, 2) : 0;

            $submissionModel->update($submissionId, [
                'criteria_scores' => json_encode($criteriaScores),
                'ai_score'        => $finalScore,
                'ai_feedback'     => $finalFeedback,
                'graded_at'       => date('Y-m-d H:i:s')
            ]);

            return redirect()->back()->with('success', 'Marks saved successfully!');
        }

        return redirect()->back()->with('error', 'Invalid rubric scores.');
    }

    // Export single report PDF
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
        foreach ($members as $mId) {
            $student = $studentModel->find($mId);
            if ($student) {
                $names[] = $student['student_name'] . ' (' . $student['student_id'] . ')';
            }
        }

        $studentNames = implode(', ', $names);

        $html = view('lecturer/pdf_single_report', [
            'submission' => $submission,
            'rubricRows' => $rubricRows,
            'studentNames' => $studentNames
        ]);

        $dompdf = new Dompdf();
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

        $studentModel = new StudentModel();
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
