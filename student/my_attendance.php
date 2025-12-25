<?php
require_once '../config.php';
check_role(['student']);

$student_id = $_SESSION['user_id'];

// Fetch student's attendance records
$stmt = $pdo->prepare("
    SELECT 
        a.check_in_time,
        a.status,
        a.distance_from_session,
        s.session_name,
        c.class_name
    FROM attendance a
    JOIN study_sessions s ON a.session_id = s.session_id
    JOIN classes c ON s.class_id = c.class_id
    WHERE a.student_id = ?
    ORDER BY a.check_in_time DESC
");
$stmt->execute([$student_id]);
$attendance_records = $stmt->fetchAll();

$page_title = 'My Attendance';
include '../includes/header.php';
?>

<div class="card">
    <h1>My Attendance History</h1>
    
    <?php if (empty($attendance_records)): ?>
        <p>You have no attendance records yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>Class</th>
                    <th>Session</th>
                    <th>Status</th>
                    <th>Distance (m)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attendance_records as $record): ?>
                    <tr>
                        <td><?php echo date('Y-m-d H:i:s', strtotime($record['check_in_time'])); ?></td>
                        <td><?php echo htmlspecialchars($record['class_name']); ?></td>
                        <td><?php echo htmlspecialchars($record['session_name']); ?></td>
                        <td>
                            <span style="color: <?php echo $record['status'] === 'present' ? 'green' : ($record['status'] === 'late' ? 'orange' : 'red'); ?>;">
                                <?php echo ucfirst($record['status']); ?>
                            </span>
                        </td>
                        <td><?php echo $record['distance_from_session']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php
include '../includes/footer.php';
?>
