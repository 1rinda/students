<?php
require_once '../config.php';
check_role(['teacher']);

$teacher_id = $_SESSION['user_id'];
$page_title = 'My Sessions';

// Handle actions like cancelling a session
$action = $_POST['action'] ?? null;
$session_id = $_POST['session_id'] ?? null;
if ($action === 'cancel' && $session_id) {
    $stmt = $pdo->prepare("UPDATE study_sessions SET status = 'cancelled' WHERE session_id = ? AND teacher_id = ?");
    $stmt->execute([$session_id, $teacher_id]);
    log_action($pdo, $teacher_id, 'cancel_session', 'study_sessions', $session_id);
    header("Location: sessions.php"); // Redirect to avoid re-posting
    exit;
}

// Fetch teacher's sessions
$stmt = $pdo->prepare("
    SELECT s.*, c.class_name
    FROM study_sessions s
    JOIN classes c ON s.class_id = c.class_id
    WHERE s.teacher_id = ?
    ORDER BY s.start_time DESC
");
$stmt->execute([$teacher_id]);
$sessions = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="card">
    <h1>My Study Sessions</h1>
    <a href="generate_qr.php" style="display: inline-block; margin-bottom: 20px; background: #28a745; color: white; padding: 10px 15px; border-radius: 5px; text-decoration: none;">+ Create New Session</a>
    
    <table>
        <thead>
            <tr>
                <th>Session Name</th>
                <th>Class</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sessions as $session): ?>
                <tr>
                    <td><?php echo htmlspecialchars($session['session_name']); ?></td>
                    <td><?php echo htmlspecialchars($session['class_name']); ?></td>
                    <td><?php echo date('Y-m-d H:i', strtotime($session['start_time'])); ?></td>
                    <td><?php echo date('Y-m-d H:i', strtotime($session['end_time'])); ?></td>
                    <td>
                        <span style="font-weight: bold; color: 
                            <?php 
                                switch($session['status']) {
                                    case 'active': echo 'green'; break;
                                    case 'scheduled': echo 'blue'; break;
                                    case 'completed': echo 'grey'; break;
                                    case 'cancelled': echo 'red'; break;
                                    default: echo 'black';
                                }
                            ?>
                        ">
                            <?php echo ucfirst($session['status']); ?>
                        </span>
                    </td>
                    <td class="actions">
                        <a href="attendance.php?class_id=<?php echo $session['class_id']; ?>&session_id=<?php echo $session['session_id']; ?>">View Attendance</a>
                        <?php if ($session['status'] === 'scheduled' || $session['status'] === 'active'): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to cancel this session?');">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="session_id" value="<?php echo $session['session_id']; ?>">
                                <button type="submit" class="delete" style="background: none; border: none; color: #e74c3c; cursor: pointer; padding: 0; font-size: inherit;">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
include '../includes/footer.php';
?>
