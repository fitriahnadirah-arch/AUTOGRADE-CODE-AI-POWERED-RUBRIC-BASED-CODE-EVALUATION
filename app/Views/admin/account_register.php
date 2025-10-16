<?= $this->extend('layout/main') ?>
<?= $this->section('title') ?>Account Register<?= $this->endSection() ?>

<?= $this->section('content') ?>

<style>
/* ====== GLOBAL ====== */
body {
    background-color: #f5f7fa;
    font-family: 'Inter', sans-serif;
    color: #1f2937;
}
.container {
    max-width: 1250px;
    margin: 20px auto;
    padding: 0 20px;
}

/* ====== HEADER ====== */
.page-header {
    margin-bottom: 30px;
    padding-bottom: 15px;
    border-bottom: 2px solid #e5e7eb;
}
.page-title {
    font-size: 2.3rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}

/* ====== FORM CARD ====== */
.form-card {
    background: #fff;
    border-radius: 12px;
    padding: 30px 25px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.06);
}
.form-card .form-label {
    font-weight: 600;
}
.form-card .form-control:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 0.2rem rgba(59,130,246,0.25);
}

/* ====== BUTTONS ====== */
.btn-submit {
    border-radius: 8px;
    font-weight: 600;
    padding: 10px 16px;
    font-size: 16px;
    color: #fff;
    border: none;
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    transition: 0.3s;
}
.btn-submit:hover {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    transform: translateY(-1px);
}

/* ====== ALERT ====== */
.alert {
    opacity: 0;
    transform: translateY(-10px);
    animation: fadeIn 0.4s forwards;
}
@keyframes fadeIn {
    to { opacity: 1; transform: translateY(0); }
}
</style>

<div class="container pt-3 pb-5">
    <div class="page-header">
        <h2 class="page-title">Account Register</h2>
    </div>

    <!-- Flash Messages -->
    <?php if(session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" id="flash-message">
            <i class="bi bi-check-circle-fill me-2"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php elseif(session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" id="flash-message">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="form-card">
        <form method="post" action="<?= base_url('admin/process-account-register') ?>" novalidate>
            <div class="mb-3">
                <label class="form-label">Username <span class="text-danger">*</span></label>
                <input type="text" name="username" class="form-control rounded-3" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control rounded-3" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Role <span class="text-danger">*</span></label>
                <div class="p-2 border rounded-3 bg-light">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="roles[]" value="admin">
                        <label class="form-check-label">Admin</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="roles[]" value="lecturer">
                        <label class="form-check-label">Lecturer</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="roles[]" value="course_coordinator">
                        <label class="form-check-label">Course Coordinator</label>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control rounded-3" required minlength="8">
            </div>

            <div class="mb-4">
                <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" name="confirm_password" class="form-control rounded-3" required minlength="8">
            </div>

            <button type="submit" class="btn-submit w-100">
                <i class="bi bi-save me-2"></i> Save
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const flash = document.getElementById('flash-message');
    if(flash) setTimeout(() => new bootstrap.Alert(flash).close(), 3000);
});
</script>

<?= $this->endSection() ?>
