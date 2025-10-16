<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>

<h2>Code Evaluation</h2>

<!-- ✅ Spinner overlay -->
<div id="loadingOverlay" 
     style="display: none; 
            position: fixed; 
            top: 0; left: 0; 
            width: 100%; height: 100%; 
            background: rgba(255, 255, 255, 0.85); 
            z-index: 9999; 
            text-align: center; 
            padding-top: 20%;
            transition: opacity 0.4s ease;">
    <div class="spinner-border text-primary" role="status" style="width: 4rem; height: 4rem;">
        <span class="visually-hidden">Evaluating...</span>
    </div>
    <h4 class="mt-3 text-dark">AI Evaluation in Progress... Please wait</h4>
</div>

<table class="table table-bordered">
    <thead>
        <tr>
            <th>Course</th>
            <th>Assessment</th>
            <th>Student(s)</th>
            <th>File</th>
            <th>Uploaded At</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($submissions as $submission): ?>
            <tr>
                <td><?= esc($submission['course_code']) ?> - <?= esc($submission['course_name']) ?></td>
                <td><?= esc($submission['assessment_title']) ?></td>
                <td><?= esc($submission['group_members']) ?></td>
                <td><?= esc($submission['filename']) ?></td>
                <td><?= esc($submission['uploaded_at']) ?></td>
                <td>
                    <a href="<?= site_url('lecturer/aiEvaluate/'.$submission['id']) ?>" 
                       class="btn btn-sm btn-success ai-evaluate-btn">AI Evaluate
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- ✅ JavaScript for showing/hiding spinner -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const buttons = document.querySelectorAll('.ai-evaluate-btn');
    const overlay = document.getElementById('loadingOverlay');

    // If evaluation was in progress last time, hide spinner smoothly
    overlay.style.opacity = 0;
    setTimeout(() => { overlay.style.display = 'none'; }, 400);

    buttons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();

            // Show spinner
            overlay.style.display = 'block';
            overlay.style.opacity = 1;

            // Save a flag so next load knows evaluation started
            sessionStorage.setItem('aiEvaluationRunning', 'true');

            // Disable all buttons
            buttons.forEach(b => b.disabled = true);

            // Redirect
            window.location.href = this.href;
        });
    });

    // Hide spinner automatically if we just came back from evaluation
    if (sessionStorage.getItem('aiEvaluationRunning')) {
        sessionStorage.removeItem('aiEvaluationRunning');
        overlay.style.display = 'none';
    }
});
</script>

<?= $this->endSection() ?>
