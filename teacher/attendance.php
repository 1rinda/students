<?php
require_once '../config.php';
check_role(['teacher']);

$teacher_id = $_SESSION['user_id'];

// Get teacher's classes
$stmt_classes = $pdo->prepare("SELECT * FROM classes WHERE teacher_id = ? ORDER BY class_name");
$stmt_classes->execute([$teacher_id]);
$classes = $stmt_classes->fetchAll();

// Get selected class and session
$selected_class_id = $_GET['class_id'] ?? null;
$selected_session_id = $_GET['session_id'] ?? null;

$sessions = [];
$attendance_records = [];

if ($selected_class_id) {
    // Get sessions for the selected class
    $stmt_sessions = $pdo->prepare("
        SELECT * FROM study_sessions 
        WHERE class_id = ? AND teacher_id = ? 
        ORDER BY start_time DESC
    ");
    $stmt_sessions->execute([$selected_class_id, $teacher_id]);
    $sessions = $stmt_sessions->fetchAll();
}

if ($selected_session_id) {
    // Get attendance for the selected session
    $stmt_attendance = $pdo->prepare("
        SELECT 
            a.check_in_time,
            a.status,
            a.distance_from_session,
            u.full_name as student_name,
            u.email as student_email
        FROM attendance a
        JOIN users u ON a.student_id = u.user_id
        WHERE a.session_id = ?
        ORDER BY u.full_name
    ");
    $stmt_attendance->execute([$selected_session_id]);
    $attendance_records = $stmt_attendance->fetchAll();
}


$page_title = 'View Attendance';
include '../includes/header.php';
?>

<div class="card">
    <h1>View Session Attendance</h1>

    <form method="GET" action="attendance.php">
        <div class="form-group">
            <label for="class_id">1. Select a Class</label>
            <select name="class_id" id="class_id" onchange="this.form.submit()">
                <option value="">-- Select Class --</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['class_id']; ?>" <?php echo $selected_class_id == $class['class_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($class['class_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <?php if ($selected_class_id && !empty($sessions)): ?>
            <div class="form-group">
                <label for="session_id">2. Select a Session</label>
                <select name="session_id" id="session_id" onchange="this.form.submit()">
                    <option value="">-- Select Session --</option>
                    <?php foreach ($sessions as $session): ?>
                        <option value="<?php echo $session['session_id']; ?>" <?php echo $selected_session_id == $session['session_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($session['session_name']); ?> (<?php echo date('Y-m-d H:i', strtotime($session['start_time'])); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php elseif ($selected_class_id): ?>
            <p>No sessions found for the selected class.</p>
        <?php endif; ?>
        
        <!-- Hidden field to keep class_id when session is selected -->
        <?php if ($selected_class_id): ?>
            <input type="hidden" name="class_id" value="<?php echo $selected_class_id; ?>">
        <?php endif; ?>
    </form>
</div>

<?php if ($selected_session_id && !empty($attendance_records)): ?>
<div class="card">
    <h2>Attendance for Session</h2>
    <table>
        <thead>
            <tr>
                <th>Student Name</th>
                <th>Student Email</th>
                <th>Check-in Time</th>
                <th>Status</th>
                <th>Distance (m)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($attendance_records as $record): ?>
                <tr>
                    <td><?php echo htmlspecialchars($record['student_name']); ?></td>
                    <td><?php echo htmlspecialchars($record['student_email']); ?></td>
                    <td><?php echo date('Y-m-d H:i:s', strtotime($record['check_in_time'])); ?></td>
                    <td>
                        <span style="color: <?php echo $record['status'] === 'present' ? 'green' : 'orange'; ?>;">
                            <?php echo ucfirst($record['status']); ?>
                        </span>
                    </td>
                    <td><?php echo $record['distance_from_session']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php elseif ($selected_session_id): ?>
<div class="card">
    <h2>Attendance for Session</h2>
    <p>No attendance records found for this session yet.</p>
</div>
<?php endif; ?>

<?php
include '../includes/footer.php';
?>
