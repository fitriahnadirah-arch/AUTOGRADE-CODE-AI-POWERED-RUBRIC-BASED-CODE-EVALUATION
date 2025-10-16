<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        h3 { text-align: center; margin-bottom: 20px; }
        h4, h5 { margin-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #333; padding: 6px; text-align: left; vertical-align: top; }
        th { background: #f2f2f2; }
        .rubric-table { margin-top: 10px; margin-bottom: 20px; }
        hr { margin: 25px 0; border: 0; border-top: 1px solid #999; }
    </style>
</head>
<body>
    <h3>Evaluation Reports</h3>

    <?php if (!empty($grades)): ?>
        <?php foreach ($grades as $g): ?>
            <h4>Student(s): <?= esc($g['group_members']) ?></h4>
            <p>
                <strong>Course:</strong> <?= esc($g['course_name']) ?> (<?= esc($g['course_code']) ?>)<br>
                <strong>Assessment:</strong> <?= esc($g['assessment_title']) ?><br>
                <strong>Total Score:</strong> <?= esc($g['score']) ?>%<br>
                <strong>Graded At:</strong> <?= esc($g['graded_at'] ?? '-') ?>
            </p>

            <h5>Rubric Evaluation:</h5>
            <?php if (!empty($g['rubric'])): ?>
                <table class="rubric-table">
                    <thead>
                        <tr>
                            <th>Criteria</th>
                            <th>Weight</th>
                            <th>Scale 5</th>
                            <th>Scale 4</th>
                            <th>Scale 3</th>
                            <th>Scale 2</th>
                            <th>Scale 1</th>
                            <th>Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($g['rubric'] as $r): ?>
                            <tr>
                                <td><?= esc($r['criteria']) ?></td>
                                <td><?= esc($r['weight']) ?></td>
                                <td><?= esc($r['scale_5']) ?></td>
                                <td><?= esc($r['scale_4']) ?></td>
                                <td><?= esc($r['scale_3']) ?></td>
                                <td><?= esc($r['scale_2']) ?></td>
                                <td><?= esc($r['scale_1']) ?></td>
                                <td><strong><?= esc($r['student_score']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p><em>No rubric defined for this assessment.</em></p>
            <?php endif; ?>

            <h5>Feedback:</h5>
            <p>
                <?php
                $fb = json_decode($g['feedback'], true);
                if (is_array($fb)) {
                    echo implode("; ", array_map('esc', $fb));
                } else {
                    echo nl2br(esc($g['feedback'] ?? 'No feedback provided'));
                }
                ?>
            </p>

            <hr>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="text-align:center;">No reports available.</p>
    <?php endif; ?>
</body>
</html>
