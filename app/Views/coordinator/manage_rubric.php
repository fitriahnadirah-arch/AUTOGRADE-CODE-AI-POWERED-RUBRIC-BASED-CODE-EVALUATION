<?= $this->extend('layout/main') ?>
<?= $this->section('title') ?>Manage Rubric<?= $this->endSection() ?>
<?= $this->section('content') ?>

<div class="container mt-4">
    <h2>Manage Rubrics & Question</h2>

    <!-- Flash messages -->
    <?php if(session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php endif; ?>
    <?php if(session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <!-- Upload Question Form -->
    <div class="mb-4">
        <form action="<?= base_url('coordinator/assessment/upload-question/'.$assessmentId) ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="question_file">Upload Question File (PDF)</label>
                <input type="file" name="question_file" id="question_file" class="form-control" accept=".pdf" required>
            </div>
            <button type="submit" class="btn btn-success mt-2">Upload Question</button>
        </form>
    </div>

    <!-- Question Preview (Editable) -->
    <?php if(session()->get('question_preview')): ?>
        <?php $preview = session()->get('question_preview'); ?>
        <div class="mt-5">
            <h4>Preview & Edit Extracted Question</h4>
            <form action="<?= base_url('coordinator/assessment/confirm-question/'.$assessmentId) ?>" method="post">
                <div class="mb-3">
                    <textarea name="question_text" class="form-control" rows="15"><?= esc($preview['question_text']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-success">Confirm & Save to Database</button>
                <a href="<?= base_url('coordinator/assessment/cancel-preview/'.$assessmentId) ?>" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    <?php endif; ?>

    <!-- Upload Rubric Excel -->
    <div class="mt-5 mb-4">
        <form action="<?= base_url('coordinator/rubric/upload-excel/'.$assessmentId) ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="rubric_file">Upload Rubric Excel</label>
                <div class="input-group">
                    <input type="file" name="rubric_file" id="rubric_file" class="form-control" accept=".xls,.xlsx" required>
                    <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#rubricExampleModal">?</button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-2">Upload Rubric</button>
        </form>
    </div>

    <!-- Rubric Excel Format Modal -->
    <div class="modal fade" id="rubricExampleModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Format Rubric Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Pastikan Excel mengikut format berikut supaya sistem boleh baca dengan betul:</p>
                    <table class="table table-bordered table-striped text-wrap align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Criteria</th>
                                <th>4 – Excellent</th>
                                <th>3 – Proficient</th>
                                <th>2 – Developing</th>
                                <th>1 – Beginning</th>
                                <th>Marks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Code Efficiency</td>
                                <td>Excellent use of logic and optimization</td>
                                <td>Good implementation, minor inefficiencies</td>
                                <td>Basic logic, needs improvement</td>
                                <td>Poor or incorrect logic</td>
                                <td>20</td>
                            </tr>
                            <tr>
                                <td>Code Readability</td>
                                <td>Clear and well-documented</td>
                                <td>Readable with minor issues</td>
                                <td>Somewhat confusing structure</td>
                                <td>Hard to read or understand</td>
                                <td>10</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Rubric Preview -->
<?php if(session()->get('rubric_preview')): ?>
    <?php 
        $preview = session()->get('rubric_preview');
        $grouped = [];
        foreach ($preview as $r) {
            $sec = $r['section'] ?? 'General Rubric';
            $grouped[$sec][] = $r;
        }
    ?>
    <div class="mt-5">
        <h4>Preview Rubric</h4>
        <form action="<?= base_url('coordinator/rubric/confirm-save/'.$assessmentId) ?>" method="post">
            <?php foreach ($grouped as $section => $rows): ?>
                <h5 class="mt-3 fw-bold"><?= esc($section) ?></h5>
                <?php 
                    $firstRow = reset($rows);
                    $scaleHeaders = array_keys(json_decode($firstRow['scales'], true));
                ?>
                <table class="table table-bordered table-striped align-middle text-wrap">
                    <thead class="table-light">
                        <tr>
                            <th>Criteria</th>
                            <?php foreach($scaleHeaders as $header): ?>
                                <th><?= esc($header) ?></th>
                            <?php endforeach; ?>
                            <th>Marks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($rows as $r): ?>
                            <tr>
                                <td><?= esc($r['criteria'] ?? '-') ?></td>
                                <?php $scales = json_decode($r['scales'], true); ?>
                                <?php foreach($scaleHeaders as $h): ?>
                                    <td><?= esc($scales[$h] ?? '-') ?></td>
                                <?php endforeach; ?>
                                <td><?= esc($r['marks'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
            <div class="mt-3">
                <button type="submit" class="btn btn-success">Confirm & Save to Database</button>
                <a href="<?= base_url('coordinator/assessment/cancel-preview/'.$assessmentId) ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>


</div>

<?= $this->endSection() ?>
