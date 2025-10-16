<?php

namespace App\Controllers;

use App\Models\CourseModel;
use App\Models\AssessmentModel;
use App\Models\RubricModel;
use App\Models\SessionModel;
use App\Controllers\BaseController;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Smalot\PdfParser\Parser;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class CoordinatorController extends BaseController
{
    // ==========================
    // Dashboard
    // ==========================
    public function dashboard()
    {
        $courseModel = new CourseModel();
        $data['course_name'] = $courseModel->select('course_name')->findAll();
        return view('coordinator/dashboard', $data);
    }

    // ==========================
    // Courses & Assignment
    // ==========================
    public function addCourses()
    {
        $db = \Config\Database::connect();
        $sessionModel = new SessionModel();
        $activeSession = $sessionModel->getActiveSession();

        $admin_courses = $activeSession
            ? $db->table('admin_courses')->where('session_id', $activeSession['id'])->get()->getResultArray()
            : [];

        $lecturers = $db->table('users')->where('role', 'lecturer')->get()->getResultArray();

        $course_lecturer_class = $db->table('course_lecturer_class clc')
            ->select('clc.course_id, users.username as lecturer_name, classes.class_name')
            ->join('users', 'users.id = clc.lecturer_id', 'left')
            ->join('classes', 'classes.id = clc.class_id', 'left')
            ->get()->getResultArray();

        return view('coordinator/courses', [
            'admin_courses' => $admin_courses,
            'lecturers' => $lecturers,
            'activeSession' => $activeSession,
            'course_lecturer_class' => $course_lecturer_class,
        ]);
    }

    public function assignLecturer($courseId)
    {
        $db = \Config\Database::connect();
        $assignments = $this->request->getPost('assignments');
        if (!$assignments || !is_array($assignments)) {
            return redirect()->back()->with('error', 'Please assign at least one lecturer & class.');
        }

        $sessionModel = new SessionModel();
        $activeSession = $sessionModel->getActiveSession();
        if (!$activeSession) {
            return redirect()->back()->with('error', 'No active session found.');
        }

        foreach ($assignments as $assignment) {
            $lecturerId = $assignment['lecturer_id'] ?? null;
            $className = $assignment['class_name'] ?? null;
            if (!$lecturerId || !$className) continue;

            // Insert class if not exists
            $class = $db->table('classes')->where('class_name', $className)->get()->getRowArray();
            if (!$class) {
                $db->table('classes')->insert([
                    'class_name' => $className,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
                $classId = $db->insertID();
            } else {
                $classId = $class['id'];
            }

            // Insert course mapping if not exists
            $course = $db->table('courses')
                ->where('course_id', $courseId)
                ->where('session_id', $activeSession['id'])
                ->get()->getRowArray();

            if (!$course) {
                $db->table('courses')->insert([
                    'course_id' => $courseId,
                    'session_id' => $activeSession['id'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
                $courseMappingId = $db->insertID();
            } else {
                $courseMappingId = $course['id'];
            }

            // Assign lecturer-class mapping
            $exists = $db->table('course_lecturer_class')
                ->where('course_id', $courseId)
                ->where('lecturer_id', $lecturerId)
                ->where('class_id', $classId)
                ->get()->getRowArray();

            if (!$exists) {
                $db->table('course_lecturer_class')->insert([
                    'course_id' => $courseId,
                    'lecturer_id' => $lecturerId,
                    'class_id' => $classId,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        return redirect()->back()->with('success', 'Lecturer(s) & class(es) assigned successfully.');
    }

    public function detailCourse($courseId)
    {
        $db = \Config\Database::connect();
        $course = $db->table('admin_courses')->where('id', $courseId)->get()->getRowArray();
        if (!$course) {
            return redirect()->back()->with('error', 'Course not found.');
        }

        $assessments = $db->table('assessments')->where('course_id', $courseId)->get()->getResultArray();
        return view('coordinator/detailCourse', ['course' => $course, 'assessments' => $assessments]);
    }

    // ==========================
    // Assessment CRUD
    // ==========================
    public function addAssessment($courseId)
    {
        $title = $this->request->getPost('title');
        $weight = $this->request->getPost('weight');
        if ($title && $weight) {
            (new AssessmentModel())->insert([
                'course_id' => $courseId,
                'title' => $title,
                'weight' => $weight
            ]);
        }
        return redirect()->to(base_url('coordinator/detailCourse/' . $courseId));
    }

    public function updateAssessment($id)
    {
        $title = $this->request->getPost('title');
        $weight = $this->request->getPost('weight');
        $model = new AssessmentModel();
        if ($title && $weight) {
            $model->update($id, [
                'title' => $title,
                'weight' => $weight,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }
        $assessment = $model->find($id);
        return redirect()->to(base_url('coordinator/detailCourse/' . $assessment['course_id']));
    }

    public function deleteAssessment($id)
    {
        $model = new AssessmentModel();
        $assessment = $model->find($id);
        if ($assessment) $model->delete($id);
        return redirect()->to(base_url('coordinator/detailCourse/' . $assessment['course_id']));
    }

    // ==========================
    // Rubric Management
    // ==========================
    public function rubric()
    {
        $db = \Config\Database::connect();
        $sessionModel = new SessionModel();
        $assessmentModel = new AssessmentModel();

        $activeSession = $sessionModel->getActiveSession();
        if (!$activeSession) {
            return redirect()->back()->with('error', 'No active session found.');
        }

        $courses = $db->table('courses')
            ->select('courses.id as mapping_id, courses.course_id, admin_courses.course_name')
            ->join('admin_courses', 'admin_courses.id = courses.course_id', 'left')
            ->where('courses.session_id', $activeSession['id'])
            ->get()->getResultArray();

        foreach ($courses as &$course) {
            $course['assessments'] = $assessmentModel->where('course_id', $course['mapping_id'])->findAll();
        }

        return view('coordinator/rubric', ['courses' => $courses, 'activeSession' => $activeSession]);
    }

    // ==========================
    // Upload Rubric Excel
    // ==========================
public function uploadRubricExcel($assessmentId)
{
    $file = $this->request->getFile('rubric_file');
    if (!$file || !$file->isValid()) {
        return redirect()->back()->with('error', 'Please upload a valid Excel file.');
    }

    $ext = strtolower($file->getClientExtension());
    if (!in_array($ext, ['xls', 'xlsx'])) {
        return redirect()->back()->with('error', 'Invalid file type. Only .xls or .xlsx allowed.');
    }

    try {
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader(ucfirst($ext));
        $spreadsheet = $reader->load($file->getTempName());
        $sheet = $spreadsheet->getActiveSheet();

        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = $sheet->getHighestDataColumn();
        $columns = $sheet->rangeToArray('A1:' . $highestColumn . '1')[0];

        $rubrics = [];
        $currentSection = 'GENERAL RUBRIC';

        for ($row = 2; $row <= $highestRow; $row++) {
            $criteriaCell = 'A' . $row;
            $criteria = trim((string)$sheet->getCell($criteriaCell)->getValue());
            if (empty($criteria)) continue;

            if (preg_match('/RUBRIC\s*QUESTION\s*\d+/i', $criteria)) {
                $currentSection = strtoupper(trim(preg_replace('/[:\-]+$/', '', $criteria)));
                continue;
            }

            $scales = [];
            foreach ($columns as $colIndex => $colName) {
                $colName = trim($colName);
                if ($colIndex == 0 || strtolower($colName) == 'marks') continue;

                $cell = Coordinate::stringFromColumnIndex($colIndex + 1) . $row;
                $value = trim((string)$sheet->getCell($cell)->getValue());
                $scales[$colName] = $value ?: null;
            }

            $marks = null;
            $marksColIndex = array_search('Marks', $columns);
            if ($marksColIndex !== false) {
                $cell = Coordinate::stringFromColumnIndex($marksColIndex + 1) . $row;
                $marks = is_numeric($sheet->getCell($cell)->getValue()) 
                    ? (int)$sheet->getCell($cell)->getValue() 
                    : null;
            }

            $rubrics[] = [
                'assessment_id' => $assessmentId,
                'section' => $currentSection,
                'criteria' => $criteria,
                'scales' => json_encode($scales),
                'marks' => $marks
            ];
        }

        if (empty($rubrics)) {
            return redirect()->back()->with('error', 'No rubric data found in Excel.');
        }

        session()->set('rubric_preview', $rubrics);
        return redirect()->back()->with('success', 'Rubric file uploaded successfully! Preview available.');

    } catch (\Throwable $e) {
        return redirect()->back()->with('error', 'Error reading Excel file: ' . $e->getMessage());
    }
}

public function confirmSaveRubric($assessmentId)
{
    $rubrics = session()->get('rubric_preview');
    if (!$rubrics) return redirect()->back()->with('error', 'No preview data found.');

    $model = new \App\Models\RubricModel();
    foreach ($rubrics as $r) {
        if (empty($r['criteria'])) continue;
        $model->insert([
            'assessment_id' => $assessmentId,
            'section' => $r['section'] ?? null,
            'criteria' => $r['criteria'] ?? null,
            'scales' => $r['scales'] ?? null,
            'marks' => $r['marks'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    session()->remove('rubric_preview');
    return redirect()->to(base_url('coordinator/rubric/manage/' . $assessmentId))
        ->with('success', 'Rubrics uploaded successfully.');
}


    public function deleteAll($assessmentId)
    {
        (new RubricModel())->where('assessment_id', $assessmentId)->delete();
        return redirect()->back()->with('success', 'All rubrics deleted successfully!');
    }

    public function manageRubric($assessmentId)
    {
        $assessment = (new AssessmentModel())->find($assessmentId);
        if (!$assessment) {
            return redirect()->back()->with('error', 'Assessment not found.');
        }

        $rubrics = (new RubricModel())->where('assessment_id', $assessmentId)->findAll();
        return view('coordinator/manage_rubric', [
            'assessmentId' => $assessmentId,
            'assessment' => $assessment,
            'rubrics' => $rubrics
        ]);
    }

    public function deletePreview($assessmentId)
    {
        session()->remove('rubric_preview');
        session()->remove('question_preview');
        return redirect()->to(base_url('coordinator/rubric/manage/' . $assessmentId))
            ->with('success', 'Preview deleted successfully.');
    }

// ==========================
// Upload PDF Question + Extract Pages + OCR (Single Extract)
// ==========================
public function uploadQuestion($assessmentId)
{
    helper('filesystem');

    $file = $this->request->getFile('question_file');
    if (!$file || !$file->isValid()) {
        return redirect()->back()->with('error', 'Invalid file upload.');
    }

    if (strtolower($file->getClientExtension()) !== 'pdf') {
        return redirect()->back()->with('error', 'Only PDF files allowed.');
    }

    // ✅ Jika sudah ada preview dalam session, jangan extract lagi
    if (session()->has('question_preview')) {
        return redirect()->back()->with('success', 'PDF already processed!');
    }

    // Folder unik untuk simpan gambar
    $uniqueId = uniqid('upload_', true);
    $outputDir = WRITEPATH . "uploads/pdf_images/assessment_{$assessmentId}_{$uniqueId}/";
    if (!is_dir($outputDir)) mkdir($outputDir, 0755, true);

    $imagePaths = [];
    $text = '';

    try {
        // 1️⃣ Extract teks PDF
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($file->getTempName());
        $text = trim($pdf->getText());

        // 2️⃣ Paths Poppler & Tesseract
        $popplerBin = 'C:\Program Files\Release-25.07.0-0\poppler-25.07.0\Library\bin';
        $pdftoppm = $popplerBin . '\pdftoppm.exe';
        $tesseractPath = 'C:\Program Files\Tesseract-OCR\tesseract.exe';

        $pdfBase = $file->getTempName();
        $outputPrefix = $outputDir . 'page_';

        // 3️⃣ Convert semua halaman PDF ke PNG (pdftoppm)
        exec('"'.$pdftoppm.'" -png '.escapeshellarg($pdfBase).' '.escapeshellarg($outputPrefix));
        $pageImgs = glob($outputDir . 'page_*.png');
        sort($pageImgs);

        foreach ($pageImgs as $img) {
            $filename = basename($img);
            $imagePaths[] = base_url('writable/uploads/pdf_images/assessment_' . $assessmentId . '_' . $uniqueId . '/' . $filename);
        }

        // 4️⃣ Optional OCR (tambah teks dari halaman gambar)
        foreach ($pageImgs as $img) {
            $ocrText = trim(shell_exec('"'.$tesseractPath.'" '.escapeshellarg($img).' stdout -l eng'));
            if ($ocrText) {
                $text .= "\n\n" . $ocrText;
            }
        }

        // Limit teks
        if (strlen($text) > 15000) {
            $text = substr($text, 0, 15000) . "\n\n[Truncated...]";
        }

    } catch (\Throwable $e) {
        return redirect()->back()->with('error', 'Extraction failed: ' . $e->getMessage());
    }

    // 5️⃣ Simpan ke session untuk preview
    session()->set('question_preview', [
        'assessment_id' => $assessmentId,
        'question_text' => $text,
        'images' => $imagePaths
    ]);

    return redirect()->back()->with('success', 'PDF uploaded & processed successfully!');
}

// ==========================
// Confirm Save to Database
// ==========================
public function confirmQuestion($assessmentId)
{
    $preview = session()->get('question_preview');
    if (!$preview) {
        return redirect()->back()->with('error', 'No question to save.');
    }

    // Ambil text baru dari form
    $questionText = $this->request->getPost('question_text') ?? $preview['question_text'];

    $dataToSave = [
        'text' => $questionText,
        'images' => $preview['images']
    ];

    (new \App\Models\AssessmentModel())->update($assessmentId, [
        'question_file' => json_encode($dataToSave, JSON_UNESCAPED_UNICODE),
        'updated_at' => date('Y-m-d H:i:s')
    ]);

    session()->remove('question_preview');
    return redirect()->back()->with('success', 'Full question text & images saved successfully!');
}


// ==========================
// Cancel Preview
// ==========================
public function cancelPreview($assessmentId)
{
    session()->remove('question_preview');
    session()->remove('rubric_preview');

    return redirect()->to(base_url('coordinator/rubric/manage/' . $assessmentId))
        ->with('success', 'Preview cancelled successfully.');
}


}
