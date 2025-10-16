<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>

<h3>Finalize Marks for Submission</h3>

<!-- 🧾 Submission Info -->
<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <h5 class="card-title mb-3">Submission Details</h5>
        <p>
            <strong>Student(s):</strong> <?= esc($submission['group_members'] ?? '-') ?><br>
            <strong>File:</strong>
            <?php if (!empty($submission['filename'])): ?>
                <a href="<?= base_url('uploads/submissions/' . $submission['filename']) ?>" target="_blank">
                    <?= esc($submission['filename']) ?>
                </a>
            <?php else: ?>
                <span class="text-muted">No file uploaded</span>
            <?php endif; ?>
            <br>
            <strong>Uploaded At:</strong> <?= esc($submission['uploaded_at'] ?? '-') ?><br>
            <strong>AI Score:</strong> <?= esc($submission['ai_score'] ?? '-') ?><br>
        </p>

        <h6><strong>AI Feedback:</strong></h6>
        <pre style="white-space: pre-wrap; background: #f8f9fa; padding: 10px; border-radius: 5px;">
<?= esc($submission['ai_feedback'] ?? 'No feedback available.') ?></pre>
    </div>
</div>

<!-- 🧮 Edit Form -->
<form action="<?= site_url('lecturer/saveEditedMarks') ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="submission_id" value="<?= esc($submission['id']) ?>">

    <!-- 🎯 Rubric Section -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-secondary text-white">
            <strong>Edit Rubric Scores</strong>
        </div>
        <div class="card-body">
            <?php if (!empty($rubricRows)): ?>

                <?php
                // Dapatkan semua scale key unik
                $allScaleKeys = [];
                foreach ($rubricRows as $r) {
                    $decoded = json_decode($r['scales'] ?? '{}', true);
                    if (is_array($decoded)) {
                        foreach (array_keys($decoded) as $key) {
                            if (!in_array($key, $allScaleKeys)) {
                                $allScaleKeys[] = $key;
                            }
                        }
                    }
                }
                sort($allScaleKeys);
                ?>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr class="text-center">
                                <th>Criteria</th>
                                <th>Weight (%)</th>
                                <?php foreach ($allScaleKeys as $key): ?>
                                    <th><?= esc($key) ?></th>
                                <?php endforeach; ?>
                                <th>Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rubricRows as $i => $r): ?>
                                <?php $decoded = json_decode($r['scales'] ?? '{}', true); ?>
                                <tr>
                                    <td><?= esc($r['criteria'] ?? '-') ?></td>
                                    <td><?= esc($r['marks'] ?? 0) ?></td>
                                    <?php foreach ($allScaleKeys as $key): ?>
                                        <td><?= esc($decoded[$key] ?? '-') ?></td>
                                    <?php endforeach; ?>
                                    <td style="width:120px;">
                                        <input type="number"
                                               name="rubric[<?= $i ?>][student_score]" 
                                               min="1" max="5" step="1"
                                               class="form-control text-center"
                                               value="<?= esc($r['student_score'] ?? '') ?>">
                                        <input type="hidden" name="rubric[<?= $i ?>][criteria]" value="<?= esc($r['criteria']) ?>">
                                        <input type="hidden" name="rubric[<?= $i ?>][weight]" value="<?= esc($r['marks'] ?? 1) ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>
                <p class="text-muted">No rubric defined for this assessment.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- 🏁 Final Section -->
    <div class="card shadow-sm">
        <div class="card-header bg-info text-white">
            <strong>Finalize Feedback & Score</strong>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <label for="final_score" class="form-label">Final Score (%)</label>
                <input type="number" step="0.01" min="0" max="100" 
                       name="final_score" id="final_score"
                       value="<?= esc($submission['ai_score'] ?? '') ?>" 
                       class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="final_feedback" class="form-label">Final Feedback</label>
                <textarea name="final_feedback" id="final_feedback" class="form-control" rows="3"><?= esc($submission['ai_feedback'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-success">
                <i class="fa fa-save"></i> Save Final Marks
            </button>
            <a href="<?= site_url('lecturer/exportSingleReportPDF/'.$submission['id']) ?>" 
               class="btn btn-danger ms-2" target="_blank">
                <i class="fa fa-file-pdf"></i> Generate Report
            </a>
            <a href="<?= site_url('lecturer/reports') ?>" class="btn btn-secondary ms-2">
                Back to Reports
            </a>
        </div>
    </div>
</form>

<?= $this->endSection() ?>
