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
            $stmt = $db->prepare("INSERT INTO enrollments (student_id, course_id, semester, year, status) VALUES (?, ?, ?, ?, 'enrolled')");
            $stmt->execute([$_POST['student_id'], $_POST['course_id'], $_POST['semester'], $_POST['year']]);
            $success = "Enrollment added successfully!";
        } elseif ($_POST['action'] == 'update_grade' && validateCSRFToken($_POST['csrf_token'])) {
            $stmt = $db->prepare("UPDATE enrollments SET grade=?, status='completed' WHERE enrollment_id=?");
            $stmt->execute([$_POST['grade'], $_POST['enrollment_id']]);
            
            // Update academic standing based on GPA
            $student_id = $_POST['student_id'];
            $gpa = $db->query("SELECT AVG(grade) as gpa FROM enrollments WHERE student_id = $student_id AND status = 'completed'")->fetch()['gpa'];
            
            $standing = 'good';
            if ($gpa < 2.0) $standing = 'probation';
            elseif ($gpa < 2.5) $standing = 'warning';
            
            $db->query("UPDATE students SET academic_standing = '$standing' WHERE student_id = $student_id");
            
            $success = "Grade updated and academic standing recalculated!";
        } elseif ($_POST['action'] == 'delete' && validateCSRFToken($_POST['csrf_token'])) {
            $stmt = $db->prepare("DELETE FROM enrollments WHERE enrollment_id = ?");
            $stmt->execute([$_POST['enrollment_id']]);
            $success = "Enrollment deleted successfully!";
        }
    }
}

// Get enrollments
$enrollments = $db->query("
    SELECT e.*, 
           s.first_name, s.last_name, s.student_id,
           c.course_code, c.course_name
    FROM enrollments e
    JOIN students s ON e.student_id = s.student_id
    JOIN courses c ON e.course_id = c.course_id
    ORDER BY e.year DESC, e.semester DESC, s.last_name
")->fetchAll();

// Get students and courses for dropdowns
$students = $db->query("SELECT student_id, first_name, last_name FROM students ORDER BY last_name")->fetchAll();
$courses = $db->query("SELECT course_id, course_code, course_name FROM courses ORDER BY course_code")->fetchAll();

$page_title = "Enrollments";
require_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Enrollments</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEnrollmentModal">
        <i class="bi bi-plus-circle"></i> Add Enrollment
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
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Semester</th>
                        <th>Year</th>
                        <th>Grade</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrollments as $enrollment): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($enrollment['first_name'] . ' ' . $enrollment['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($enrollment['course_code'] . ' - ' . $enrollment['course_name']); ?></td>
                        <td><?php echo htmlspecialchars($enrollment['semester']); ?></td>
                        <td><?php echo $enrollment['year']; ?></td>
                        <td>
                            <?php if ($enrollment['grade']): ?>
                                <strong><?php echo number_format($enrollment['grade'], 2); ?></strong>
                            <?php else: ?>
                                <span class="text-muted">Not graded</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $enrollment['status'] == 'completed' ? 'success' : 'primary'; ?>">
                                <?php echo ucfirst($enrollment['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($enrollment['status'] != 'completed'): ?>
                            <button class="btn btn-sm btn-success" onclick='addGrade(<?php echo json_encode($enrollment); ?>)'>
                                <i class="bi bi-check-circle"></i> Grade
                            </button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-danger" onclick="deleteEnrollment(<?php echo $enrollment['enrollment_id']; ?>)">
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

<!-- Add Enrollment Modal -->
<div class="modal fade" id="addEnrollmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Enrollment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Student</label>
                        <select class="form-select" name="student_id" required>
                            <option value="">Select Student</option>
                            <?php foreach ($students as $student): ?>
                            <option value="<?php echo $student['student_id']; ?>">
                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Course</label>
                        <select class="form-select" name="course_id" required>
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['course_id']; ?>">
                                <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Semester</label>
                        <select class="form-select" name="semester" required>
                            <option value="Fall">Fall</option>
                            <option value="Spring">Spring</option>
                            <option value="Summer">Summer</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Year</label>
                        <input type="number" class="form-control" name="year" value="<?php echo date('Y'); ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Enrollment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Grade Modal -->
<div class="modal fade" id="addGradeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add Grade</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_grade">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="enrollment_id" id="grade_enrollment_id">
                    <input type="hidden" name="student_id" id="grade_student_id">
                    
                    <p><strong>Student:</strong> <span id="grade_student_name"></span></p>
                    <p><strong>Course:</strong> <span id="grade_course_name"></span></p>
                    
                    <div class="mb-3">
                        <label class="form-label">Grade (0.00 - 4.00)</label>
                        <input type="number" class="form-control" name="grade" step="0.01" min="0" max="4" required>
                        <small class="text-muted">A=4.0, B=3.0, C=2.0, D=1.0, F=0.0</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Grade</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function addGrade(enrollment) {
    document.getElementById('grade_enrollment_id').value = enrollment.enrollment_id;
    document.getElementById('grade_student_id').value = enrollment.student_id;
    document.getElementById('grade_student_name').textContent = enrollment.first_name + ' ' + enrollment.last_name;
    document.getElementById('grade_course_name').textContent = enrollment.course_code + ' - ' + enrollment.course_name;
    new bootstrap.Modal(document.getElementById('addGradeModal')).show();
}

function deleteEnrollment(id) {
    if (confirm('Are you sure you want to delete this enrollment?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="enrollment_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
