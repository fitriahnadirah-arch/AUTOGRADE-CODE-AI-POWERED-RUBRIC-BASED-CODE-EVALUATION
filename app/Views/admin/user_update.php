<?= $this->extend('layout/main') ?>  
<?= $this->section('title') ?>User Management<?= $this->endSection() ?>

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

/* ====== TABLE ====== */
.table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 6px 20px rgba(0,0,0,0.06);
}
.table thead th {
    background-color: #3b82f6;
    color: #fff;
    font-weight: 600;
    padding: 12px 16px;
    text-align: left;
}
.table tbody tr:nth-child(even) {
    background-color: #f9fafb;
}
.table tbody tr:hover {
    background-color: #e0f2fe;
}
.table tbody td {
    padding: 12px 16px;
    font-size: 15px;
    vertical-align: middle;
}
.table td:last-child {
    white-space: nowrap;
    text-align: center;
}

/* ====== ROLE CHIPS ====== */
.role-chip {
    font-size: 0.8rem;
    padding: 0.35rem 0.8rem;
    border-radius: 50px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.role-admin { background: #2563eb; color: #fff; }
.role-lecturer { background: #10b981; color: #fff; }
.role-coordinator { background: #f59e0b; color: #212529; }

/* ====== BUTTONS ====== */
.btn-update {
    border-radius: 8px;
    font-weight: 600;
    padding: 6px 12px;
    font-size: 14px;
    color: #fff;
    border: none;
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: 0.3s;
}
.btn-update:hover {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    transform: translateY(-1px);
}

/* ====== MODALS ====== */
.modal-content {
    border-radius: 18px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}
.modal-header { 
    background-color: #f1f5fb;
    border-bottom: none;
    border-top-left-radius: 18px;
    border-top-right-radius: 18px;
}
.modal-header h5 { font-weight: 700; }
.modal-footer { border-top: none; }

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
        <h2 class="page-title">User Management</h2>
    </div>

    <?php if(session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" id="flash-message">
            <i class="bi bi-check-circle-fill me-2"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if(session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" id="flash-message">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Users Table -->
    <table class="table table-striped table-hover align-middle mb-0">
        <thead>
            <tr>
                <th>No.</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php $i=1; foreach($users as $user): ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><?= esc($user['username']) ?></td>
                <td><?= esc($user['email']) ?></td>
                <td>
                    <?php foreach(explode(',', $user['role']) as $role):
                        $trim = trim($role); ?>
                        <span class="role-chip
                            <?= $trim == 'admin' ? 'role-admin' : '' ?>
                            <?= $trim == 'lecturer' ? 'role-lecturer' : '' ?>
                            <?= $trim == 'course_coordinator' ? 'role-coordinator' : '' ?>">
                            <?= ucfirst($trim) ?>
                        </span>
                    <?php endforeach; ?>
                </td>
                <td>
                    <button class="btn-update" data-bs-toggle="modal" data-bs-target="#editUserModal<?= $user['id'] ?>">
                        <i class="bi bi-pencil-square"></i> Edit
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modals -->
<?php foreach($users as $user): ?>
<div class="modal fade" id="editUserModal<?= $user['id'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?= base_url('admin/update-user-role') ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Update Role - <?= esc($user['username']) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="roles[]" value="admin"
                            <?= strpos($user['role'], 'admin') !== false ? 'checked' : '' ?> >
                        <label class="form-check-label">Admin</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="roles[]" value="lecturer"
                            <?= strpos($user['role'], 'lecturer') !== false ? 'checked' : '' ?> >
                        <label class="form-check-label">Lecturer</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="roles[]" value="course_coordinator"
                            <?= strpos($user['role'], 'course_coordinator') !== false ? 'checked' : '' ?> >
                        <label class="form-check-label">Coordinator</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const flash = document.getElementById('flash-message');
    if(flash) setTimeout(() => new bootstrap.Alert(flash).close(), 3000);
});
</script>

<?= $this->endSection() ?>
