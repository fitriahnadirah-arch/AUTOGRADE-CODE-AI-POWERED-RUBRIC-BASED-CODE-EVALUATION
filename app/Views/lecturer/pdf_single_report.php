<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Student Report</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #000;
            margin: 20px;
        }
        h2, h3 {
            margin-bottom: 6px;
        }
        hr {
            margin: 10px 0;
            border: none;
            border-top: 1px solid #555;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #555;
            padding: 6px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #efefef;
        }
        .info {
            margin-bottom: 20px;
        }
        .no-data {
            color: #777;
            font-style: italic;
        }
    </style>
</head>
<body>

    <h2>Assessment Report</h2>
    <hr>

    <div class="info">
        <p><strong>Course:</strong> <?= esc($submission['course_name'] ?? '-') ?> (<?= esc($submission['course_code'] ?? '-') ?>)</p>
        <p><strong>Assessment:</strong> <?= esc($submission['assessment_title'] ?? '-') ?></p>
        <p><strong>Student(s):</strong> <?= esc($studentNames ?? '-') ?></p>
        <p><strong>File:</strong> <?= esc($submission['filename'] ?? '-') ?></p>
        <p><strong>Uploaded:</strong> <?= esc($submission['uploaded_at'] ?? '-') ?></p>
    </div>

    <h3>Rubric Evaluation</h3>
    <?php if (!empty($rubricRows)): ?>
        <table>
            <thead>
                <tr>
                    <th>Criteria</th>
                    <th>Scale 4</th>
                    <th>Scale 3</th>
                    <th>Scale 2</th>
                    <th>Scale 1</th>
                    <th>Marks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rubricRows as $r): ?>
                    <tr>
                        <td><?= esc($r['criteria'] ?? '-') ?></td>
                        <td><?= esc($r['scale_4'] ?? '-') ?></td>
                        <td><?= esc($r['scale_3'] ?? '-') ?></td>
                        <td><?= esc($r['scale_2'] ?? '-') ?></td>
                        <td><?= esc($r['scale_1'] ?? '-') ?></td>
                        <td><?= esc($r['marks'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="no-data">No rubric data found for this assessment.</p>
    <?php endif; ?>

    <h3>Final Evaluation</h3>
    <p><strong>Final Score:</strong> <?= esc($submission['ai_score'] ?? '-') ?>%</p>
    <p><strong>Final Feedback:</strong></p>
    <p><?= nl2br(esc($submission['ai_feedback'] ?? 'No feedback available.')) ?></p>

</body>
</html>
