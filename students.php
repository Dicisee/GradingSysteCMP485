<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add' && validateCSRFToken($_POST['csrf_token'])) {
            $stmt = $db->prepare("INSERT INTO students (first_name, last_name, email, enrollment_date, major_id, advisor_id, academic_standing) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['first_name'],
                $_POST['last_name'],
                $_POST['email'],
                $_POST['enrollment_date'],
                $_POST['major_id'],
                $_SESSION['advisor_id'],
                $_POST['academic_standing']
            ]);
            $success = "Student added successfully!";
        } elseif ($_POST['action'] == 'update' && validateCSRFToken($_POST['csrf_token'])) {
            $stmt = $db->prepare("UPDATE students SET first_name=?, last_name=?, email=?, major_id=?, academic_standing=? WHERE student_id=?");
            $stmt->execute([
                $_POST['first_name'],
                $_POST['last_name'],
                $_POST['email'],
                $_POST['major_id'],
                $_POST['academic_standing'],
                $_POST['student_id']
            ]);
            $success = "Student updated successfully!";
        } elseif ($_POST['action'] == 'delete' && validateCSRFToken($_POST['csrf_token'])) {
            $stmt = $db->prepare("DELETE FROM students WHERE student_id = ?");
            $stmt->execute([$_POST['student_id']]);
            $success = "Student deleted successfully!";
        }
    }
}

// Get all students with major info
$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';

$query = "SELECT s.*, m.major_name, 
          COALESCE(AVG(e.grade), 0) as gpa,
          COUNT(DISTINCT e.enrollment_id) as total_courses
          FROM students s
          LEFT JOIN majors m ON s.major_id = m.major_id
          LEFT JOIN enrollments e ON s.student_id = e.student_id AND e.status = 'completed'
          WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (s.first_name LIKE :search OR s.last_name LIKE :search OR s.email LIKE :search)";
}
if (!empty($filter)) {
    $query .= " AND s.academic_standing = :filter";
}

$query .= " GROUP BY s.student_id ORDER BY s.student_id DESC";

$stmt = $db->prepare($query);
if (!empty($search)) {
    $stmt->bindValue(':search', '%' . $search . '%');
}
if (!empty($filter)) {
    $stmt->bindValue(':filter', $filter);
}
$stmt->execute();
$students = $stmt->fetchAll();

// Get majors for dropdown
$majors = $db->query("SELECT * FROM majors ORDER BY major_name")->fetchAll();

$page_title = "Students";
require_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Students</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
        <i class="bi bi-plus-circle"></i> Add Student
    </button>
</div>

<?php if (isset($success)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="GET" class="row g-3 mb-3">
            <div class="col-md-6">
                <input type="text" class="form-control" name="search" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-4">
                <select class="form-select" name="filter">
                    <option value="">All Standings</option>
                    <option value="good" <?php echo $filter == 'good' ? 'selected' : ''; ?>>Good</option>
                    <option value="probation" <?php echo $filter == 'probation' ? 'selected' : ''; ?>>Probation</option>
                    <option value="warning" <?php echo $filter == 'warning' ? 'selected' : ''; ?>>Warning</option>
                    <option value="suspension" <?php echo $filter == 'suspension' ? 'selected' : ''; ?>>Suspension</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-secondary w-100">Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Major</th>
                        <th>GPA</th>
                        <th>Courses</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?php echo $student['student_id']; ?></td>
                        <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                        <td><?php echo htmlspecialchars($student['major_name'] ?? 'N/A'); ?></td>
                        <td><?php echo number_format($student['gpa'], 2); ?></td>
                        <td><?php echo $student['total_courses']; ?></td>
                        <td>
                            <span class="badge bg-<?php 
                                echo $student['academic_standing'] == 'good' ? 'success' : 
                                    ($student['academic_standing'] == 'probation' ? 'warning' : 'danger'); 
                            ?>">
                                <?php echo ucfirst($student['academic_standing']); ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" onclick="viewStudent(<?php echo $student['student_id']; ?>)">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-warning" onclick='editStudent(<?php echo htmlspecialchars(json_encode($student), ENT_QUOTES); ?>)'>
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="deleteStudent(<?php echo $student['student_id']; ?>)">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">First Name</label>
                        <input type="text" class="form-control" name="first_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Last Name</label>
                        <input type="text" class="form-control" name="last_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Enrollment Date</label>
                        <input type="date" class="form-control" name="enrollment_date" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Major</label>
                        <select class="form-select" name="major_id" required>
                            <option value="">Select Major</option>
                            <?php foreach ($majors as $major): ?>
                            <option value="<?php echo $major['major_id']; ?>"><?php echo htmlspecialchars($major['major_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Academic Standing</label>
                        <select class="form-select" name="academic_standing" required>
                            <option value="good">Good</option>
                            <option value="probation">Probation</option>
                            <option value="warning">Warning</option>
                            <option value="suspension">Suspension</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="student_id" id="edit_student_id">
                    
                    <div class="mb-3">
                        <label class="form-label">First Name</label>
                        <input type="text" class="form-control" name="first_name" id="edit_first_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Last Name</label>
                        <input type="text" class="form-control" name="last_name" id="edit_last_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" id="edit_email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Major</label>
                        <select class="form-select" name="major_id" id="edit_major_id" required>
                            <?php foreach ($majors as $major): ?>
                            <option value="<?php echo $major['major_id']; ?>"><?php echo htmlspecialchars($major['major_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Academic Standing</label>
                        <select class="form-select" name="academic_standing" id="edit_academic_standing" required>
                            <option value="good">Good</option>
                            <option value="probation">Probation</option>
                            <option value="warning">Warning</option>
                            <option value="suspension">Suspension</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editStudent(student) {
    document.getElementById('edit_student_id').value = student.student_id;
    document.getElementById('edit_first_name').value = student.first_name;
    document.getElementById('edit_last_name').value = student.last_name;
    document.getElementById('edit_email').value = student.email;
    document.getElementById('edit_major_id').value = student.major_id;
    document.getElementById('edit_academic_standing').value = (student.academic_standing || 'good').toLowerCase();
    new bootstrap.Modal(document.getElementById('editStudentModal')).show();
}

function deleteStudent(id) {
    if (confirm('Are you sure you want to delete this student? This will also delete all enrollment records.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="student_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function viewStudent(id) {
    window.location.href = 'student_details.php?id=' + id;
}
</script>

<?php require_once 'includes/footer.php'; ?>
