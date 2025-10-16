<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>

<h3>All Submissions Report</h3>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
<?php endif; ?>

<table class="table table-bordered table-striped align-middle">
    <thead class="table-dark">
        <tr>
            <th>Course</th>
            <th>Assessment</th>
            <th>Student(s)</th>
            <th>File</th>
            <th>AI Score</th>
            <th>AI Feedback</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($submissions)): ?>
            <?php foreach ($submissions as $s): ?>
                <tr>
                    <td><?= esc($s['course_name']) ?> (<?= esc($s['course_code']) ?>)</td>
                    <td><?= esc($s['assessment_title']) ?></td>
                    <td><?= esc($s['group_members']) ?></td>
                    <td>
                        <a href="<?= base_url('uploads/submissions/' . $s['filename']) ?>" target="_blank">
                            <?= esc($s['filename']) ?>
                        </a>
                    </td>
                    <td><strong><?= esc($s['ai_score'] ?? '-') ?></strong></td>
                    <td style="white-space: pre-wrap; max-width: 400px;">
                        <?= esc($s['ai_feedback'] ?? '-') ?>
                    </td>
                    <td>
                        <a href="<?= site_url('lecturer/editSingleSubmission/'.$s['id']) ?>" 
                           class="btn btn-sm btn-primary mb-1">
                            <i class="fa fa-pen"></i> Edit / Finalize
                        </a>
                        <a href="<?= site_url('lecturer/exportSingleReportPDF/'.$s['id']) ?>" 
                           class="btn btn-sm btn-danger" target="_blank">
                            <i class="fa fa-file-pdf"></i> Report
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="7" class="text-center">No submissions found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?= $this->endSection() ?>
