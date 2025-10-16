<?= $this->extend('layout/main') ?> 
<?= $this->section('content') ?>

<style>
/* ====== GLOBAL STYLING ====== */
body {
  background-color: #f5f7fa;
  font-family: 'Inter', sans-serif;
  color: #1f2937;
}

/* ====== CONTAINER ====== */
.container {
  max-width: 1250px; 
  margin: 0 auto; 
  margin-top: -5px;
  padding: 0 20px;
}

/* ====== PAGE HEADER ====== */
.page-header {
  margin-bottom: 30px;
  padding: 20px 0 15px 0;
  border-bottom: 2px solid #e5e7eb;
}

.page-title {
  font-size: 2.3rem;
  font-weight: 700;
  color: #0f172a;
  letter-spacing: -0.5px;
  margin: 0;
}

/* ====== CARD DESIGN ====== */
.card {
  border: none;
  border-radius: 18px;
  background: #ffffff;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
  transition: all 0.3s ease;
}
.card:hover {
  transform: translateY(-2px);
}

/* ====== FORM STYLING ====== */
.add-session input {
  border-radius: 10px;
  border: 1px solid #e5e7eb;
  padding: 12px 16px;
  transition: all 0.2s ease;
  font-size: 15px;
}
.add-session input:focus {
  border-color: #93c5fd;
  box-shadow: 0 0 0 3px rgba(147, 197, 253, 0.4);
}

.add-session button {
  border-radius: 10px;
  font-weight: 600;
  font-size: 15px;
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  border: none;
  transition: all 0.3s ease;
  color: #fff;
  padding: 10px 16px;
}
.add-session button:hover {
  background: linear-gradient(135deg, #2563eb, #1e40af);
}

/* ====== TABLE STYLING ====== */
.table {
  border-collapse: collapse;
  width: 100%;
}
.table thead th {
  background-color: #f0f4f8;
  color: #000;
  border: none;
  font-weight: 600;
  padding: 16px;
  text-align: left;
}

.table thead th:first-child {
  border-top-left-radius: 12px;
  border-bottom-left-radius: 12px;
}
.table thead th:last-child {
  border-top-right-radius: 12px;
  border-bottom-right-radius: 12px;
}

.table tbody tr {
  background-color: #fff;
  border-bottom: 1px solid #e5e7eb;
  transition: all 0.2s ease;
}
.table tbody tr:hover {
  background-color: #f9fafb;
}
.table tbody td {
  border: none;
  padding: 14px 18px;
  vertical-align: middle;
  font-size: 15px;
  color: #000;
}

/* ====== TOGGLE SWITCH ====== */
.switch {
  position: relative;
  display: inline-block;
  width: 54px;
  height: 30px;
}
.switch input { display: none; }
.slider {
  position: absolute;
  cursor: pointer;
  top: 0; left: 0; right: 0; bottom: 0;
  background-color: #f87171;
  transition: 0.4s;
  border-radius: 30px;
}
.slider:before {
  position: absolute;
  content: "";
  height: 22px; width: 22px;
  left: 4px; bottom: 4px;
  background-color: white;
  transition: 0.4s;
  border-radius: 50%;
}
input:checked + .slider {
  background-color: #22c55e;
}
input:checked + .slider:before {
  transform: translateX(24px);
}

/* ====== STATUS TEXT ====== */
.status-text {
  font-weight: 600;
  margin-left: 10px;
  text-transform: capitalize;
  font-size: 15px;
}
.status-text.active { color: #16a34a; }
.status-text.inactive { color: #dc2626; }

/* ====== BUTTONS ====== */
.btn-danger {
  border-radius: 8px;
  font-weight: 600;
  padding: 8px 14px;
  font-size: 14px;
}
.btn-danger:hover {
  background-color: #dc2626;
  border-color: #dc2626;
}

/* ====== MODAL ====== */
.modal-content {
  border: none;
  border-radius: 18px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}
.modal-header {
  background-color: #f1f5fb;
  border-bottom: none;
  border-top-left-radius: 18px;
  border-top-right-radius: 18px;
}
.modal-footer {
  border-top: none;
}

/* ====== ALERT ANIMATION ====== */
.alert {
  opacity: 0;
  transform: translateY(-10px);
  animation: fadeIn 0.4s forwards;
}
@keyframes fadeIn {
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>

<div class="container pt-3 pb-5">
  <div class="page-header">
    <h2 class="page-title">Session Management</h2>
  </div>

  <!-- Add Session Form -->
  <div class="card p-4 mb-4 add-session">
    <h6 class="fw-semibold mb-3">Add New Session</h6>

    <?php if(session()->getFlashdata('success')): ?>
      <div class="alert alert-success" id="alertBox"><?= session()->getFlashdata('success') ?></div>
    <?php elseif(session()->getFlashdata('error')): ?>
      <div class="alert alert-danger" id="alertBox"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <form method="post" action="<?= base_url('admin/save-session') ?>" class="row g-3 needs-validation" novalidate>
      <div class="col-md-9">
        <input type="text" name="session_name" class="form-control" placeholder="e.g. Session I 2025/2026" required>
        <div class="invalid-feedback">Please enter a session name.</div>
      </div>
      <div class="col-md-3 d-grid">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-plus-circle me-1"></i> Add Session
        </button>
      </div>
    </form>
  </div>

  <!-- Session Table -->
  <div class="card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h6 class="fw-semibold mb-0">Academic Session List</h6>
    </div>

    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th style="width:5%">No</th>
            <th>Session</th>
            <th style="width:20%">Status</th>
            <th style="width:15%">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php $no=1; foreach($sessions as $s): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td class="fw-semibold"><?= esc($s['session_name']) ?></td>
            <td>
              <form method="post" action="<?= base_url('admin/toggle-status/'.$s['id']) ?>" class="d-flex align-items-center gap-2">
                <label class="switch">
                  <input type="checkbox" onchange="this.form.submit()" <?= $s['status']=='active'?'checked':'' ?>>
                  <span class="slider"></span>
                </label>
                <span class="status-text <?= $s['status']=='active'?'active':'inactive' ?>">
                  <?= ucfirst($s['status']) ?>
                </span>
              </form>
            </td>
            <td>
              <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="<?= $s['id'] ?>">
                <i class="bi bi-trash"></i> Delete
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($sessions)): ?>
          <tr>
            <td colspan="4" class="text-center text-muted">No sessions found.</td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="<?= base_url('admin/delete-session') ?>">
        <div class="modal-header">
          <h5 class="modal-title fw-semibold">Confirm Deletion</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          Are you sure you want to delete this session?
          <input type="hidden" name="id" id="delete_id">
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
// Auto-hide alert after few seconds
const alertBox = document.getElementById('alertBox');
if (alertBox) {
  setTimeout(() => {
    alertBox.style.transition = 'opacity 0.6s';
    alertBox.style.opacity = '0';
    setTimeout(() => alertBox.remove(), 600);
  }, 3500);
}

// Modal delete id setter
const modal = document.getElementById('deleteModal');
modal.addEventListener('show.bs.modal', event => {
  const button = event.relatedTarget;
  document.getElementById('delete_id').value = button.getAttribute('data-id');
});

//  Form validation
(() => {
  'use strict'
  const forms = document.querySelectorAll('.needs-validation')
  Array.from(forms).forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.checkValidity()) {
        event.preventDefault()
        event.stopPropagation()
      }
      form.classList.add('was-validated')
    }, false)
  })
})();
</script>

<?= $this->endSection() ?>
