<?= $this->extend('layout/main') ?> 
<?= $this->section('title') ?>Courses<?= $this->endSection() ?>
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

/* ====== CARD ====== */
.card {
    border: none;
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
    transition: all 0.3s ease;
}
.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.12);
}
.card-title {
    font-weight: 700;
    margin-bottom: 1rem;
}

/* ====== FORM ====== */
.add-course input, .add-course select,
.modal-body input, .modal-body select {
    border-radius: 10px;
    border: 1px solid #e5e7eb;
    padding: 12px 16px;
    font-size: 15px;
    transition: all 0.2s ease;
}
.add-course input:focus, .add-course select:focus,
.modal-body input:focus, .modal-body select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(147, 197, 253, 0.4);
}
.add-course button {
    border-radius: 10px;
    font-weight: 600;
    font-size: 15px;
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    border: none;
    color: #fff;
    padding: 10px 16px;
    transition: all 0.3s ease;
}
.add-course button:hover {
    background: linear-gradient(135deg, #2563eb, #1e40af);
}

/* ====== TABLE ====== */
.table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
}
.table thead th {
    background-color: #3b82f6;
    color: #fff;
    font-weight: 600;
    padding: 16px 20px;
    text-align: left;
    white-space: normal;        /* auto turun baris */
    vertical-align: middle;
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
    white-space: normal;        /* supaya data tak bertindan */
    word-wrap: break-word;
    vertical-align: middle;
}
.table-responsive {
    overflow-x: hidden !important; /* tiada scrollbar bawah */
}
.table td:last-child {
    white-space: nowrap;
}
.table .btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* ====== SEARCH BAR ====== */
.search-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 6px 12px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
}
.search-bar input {
    border: none;
    outline: none;
    font-size: 15px;
    flex: 1 1 200px;
    padding: 6px 10px;
    border-radius: 8px;
    background: #f9fafb;
}
.search-bar .search-btn, .search-bar .reset-btn {
    border-radius: 8px;
    border: none;
    padding: 6px 14px;
    font-size: 14px;
    color: #fff;
    transition: 0.3s;
    text-decoration: none;
}
.search-bar .search-btn { background: #2563eb; }
.search-bar .search-btn:hover { background: #1e40af; }
.search-bar .reset-btn { background: #6b7280; }
.search-bar .reset-btn:hover { background: #4b5563; }

/* ====== BUTTONS ====== */
.btn-warning, .btn-danger {
    border-radius: 8px;
    font-weight: 600;
    padding: 6px 12px;
    font-size: 14px;
}
.btn-warning:hover { background-color: #f59e0b; border-color: #d97706; }
.btn-danger:hover { background-color: #dc2626; border-color: #b91c1c; }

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
        <h2 class="page-title">Courses Management</h2>
    </div>

    <!-- Add Course Form -->
    <div class="card mb-4">
        <div class="card-body p-4">
            <h4 class="card-title">Add New Course</h4>
            <hr>
            <form action="<?= base_url('admin/storeCourse') ?>" method="post" class="needs-validation add-course" novalidate>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Course Name</label>
                    <input type="text" name="course_name" class="form-control" placeholder="Enter course name" required>
                    <div class="invalid-feedback">Please enter the course name.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Course Code</label>
                    <input type="text" name="course_code" class="form-control" placeholder="Enter course code" required>
                    <div class="invalid-feedback">Please enter the course code.</div>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Credit Hour</label>
                        <select name="credit_hour" class="form-select" required>
                            <option value="">-- Select Credit Hour --</option>
                            <?php for($i=1;$i<=4;$i++): ?>
                                <option value="<?= $i ?>"><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                        <div class="invalid-feedback">Please select a credit hour.</div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Semester</label>
                        <select name="semester" class="form-select" required>
                            <option value="">-- Select Semester --</option>
                            <?php for($i=1;$i<=5;$i++): ?>
                                <option value="<?= $i ?>"><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                        <div class="invalid-feedback">Please select a semester.</div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Academic Session</label>
                        <select name="session_id" class="form-select" required>
                            <option value="">-- Select Session --</option>
                            <?php if(!empty($sessions)): ?>
                                <?php foreach($sessions as $session): ?>
                                    <?php if($session['status'] === 'active'): ?>
                                        <option value="<?= esc($session['id']) ?>"><?= esc($session['session_name']) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <div class="invalid-feedback">Please select a session.</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Coordinator</label>
                    <select name="coordinator_id" class="form-select" required>
                        <option value="">-- Select Coordinator --</option>
                        <?php if(!empty($coordinators)): ?>
                            <?php foreach($coordinators as $coordinator): ?>
                                <option value="<?= esc($coordinator['id']) ?>"><?= esc($coordinator['username']) ?> (<?= esc($coordinator['email']) ?>)</option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <div class="invalid-feedback">Please select a coordinator.</div>
                </div>
                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-primary fw-bold px-4 me-2">
                        <i class="bi bi-save me-1"></i> Save
                    </button>
                    <button type="reset" class="btn btn-secondary px-4">
                        <i class="bi bi-x-circle me-1"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Course Table -->
    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <h4 class="card-title mb-2 mb-md-0">Course Information</h4>
                <form action="<?= base_url('admin/courses/search') ?>" method="get" class="search-bar mt-2 mt-md-0">
                    <input type="text" name="query" placeholder="Search courses..." value="<?= esc($query ?? '') ?>">
                    <button type="submit" class="search-btn">Search</button>
                    <a href="<?= base_url('admin/courses') ?>" class="reset-btn">Reset</a>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Credit Hour</th>
                            <th>Semester</th>
                            <th>Session</th>
                            <th>Coordinator</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($courses)): ?>
                            <?php $i=1; foreach($courses as $course): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><?= esc($course['course_code']) ?></td>
                                    <td><?= esc($course['course_name']) ?></td>
                                    <td><?= esc($course['credit_hour']) ?></td>
                                    <td><?= esc($course['semester']) ?></td>
                                    <td><?= esc($course['session_name'] ?? '-') ?></td>
                                    <td><?= esc($course['coordinator_name'] ?? '-') ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-warning"
                                                data-bs-toggle="modal"
                                                data-bs-target="#updateCourseModal"
                                                data-id="<?= $course['id'] ?>"
                                                data-code="<?= esc($course['course_code']) ?>"
                                                data-name="<?= esc($course['course_name']) ?>"
                                                data-hour="<?= esc($course['credit_hour']) ?>"
                                                data-semester="<?= esc($course['semester']) ?>"
                                                data-coordinator="<?= esc($course['coordinator_id'] ?? '') ?>"
                                                data-session="<?= esc($course['session_id'] ?? '') ?>">
                                            <i class="bi bi-pencil-square"></i> Update
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteCourseModal"
                                                data-id="<?= $course['id'] ?>">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted fw-bold">No courses added yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Update & Delete Modals -->
<div class="modal fade" id="updateCourseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?= base_url('admin/updateCourse') ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Update Course</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="course_id">
                    <div class="mb-3">
                        <label class="form-label">Course Code</label>
                        <input type="text" class="form-control" name="course_code" id="course_code">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Course Name</label>
                        <input type="text" class="form-control" name="course_name" id="course_name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Credit Hour</label>
                        <input type="number" class="form-control" name="credit_hour" id="credit_hour">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Semester</label>
                        <input type="number" class="form-control" name="semester" id="semester">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Academic Session</label>
                        <select name="session_id" id="update_session_id" class="form-select" required>
                            <option value="">-- Select Session --</option>
                            <?php if(!empty($sessions)): ?>
                                <?php foreach($sessions as $session): ?>
                                    <?php if($session['status'] === 'active'): ?>
                                        <option value="<?= esc($session['id']) ?>"><?= esc($session['session_name']) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Coordinator</label>
                        <select name="coordinator_id" id="coordinator_id" class="form-select" required>
                            <option value="">-- Select Coordinator --</option>
                            <?php if(!empty($coordinators)): ?>
                                <?php foreach($coordinators as $coordinator): ?>
                                    <option value="<?= esc($coordinator['id']) ?>"><?= esc($coordinator['username']) ?> (<?= esc($coordinator['email']) ?>)</option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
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

<div class="modal fade" id="deleteCourseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?= base_url('admin/deleteCourse') ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this course?
                    <input type="hidden" name="id" id="delete_course_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const updateModal = document.getElementById('updateCourseModal');
updateModal.addEventListener('show.bs.modal', event => {
    const button = event.relatedTarget;
    document.getElementById('course_id').value = button.getAttribute('data-id');
    document.getElementById('course_code').value = button.getAttribute('data-code');
    document.getElementById('course_name').value = button.getAttribute('data-name');
    document.getElementById('credit_hour').value = button.getAttribute('data-hour');
    document.getElementById('semester').value = button.getAttribute('data-semester');
    document.getElementById('coordinator_id').value = button.getAttribute('data-coordinator');
    document.getElementById('update_session_id').value = button.getAttribute('data-session');
});

const deleteModal = document.getElementById('deleteCourseModal');
deleteModal.addEventListener('show.bs.modal', event => {
    const button = event.relatedTarget;
    document.getElementById('delete_course_id').value = button.getAttribute('data-id');
});
</script>

<?= $this->endSection() ?>
