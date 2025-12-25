<?php
require_once '../config.php';
check_role(['student']);

$student_id = $_SESSION['user_id'];
$page_title = 'My Classes';

// Fetch student's enrolled classes
$stmt = $pdo->prepare("
    SELECT 
        c.class_name,
        c.class_code,
        c.schedule,
        c.location_name,
        u.full_name as teacher_name
    FROM enrollments e
    JOIN classes c ON e.class_id = c.class_id
    JOIN users u ON c.teacher_id = u.user_id
    WHERE e.student_id = ?
    ORDER BY c.class_name
");
$stmt->execute([$student_id]);
$classes = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="card">
    <h1>My Enrolled Classes</h1>
    
    <?php if (empty($classes)): ?>
        <p>You are not currently enrolled in any classes.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Class Name</th>
                    <th>Code</th>
                    <th>Teacher</th>
                    <th>Schedule</th>
                    <th>Location</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($classes as $class): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                        <td><?php echo htmlspecialchars($class['class_code']); ?></td>
                        <td><?php echo htmlspecialchars($class['teacher_name']); ?></td>
                        <td><?php echo htmlspecialchars($class['schedule'] ?? 'Not specified'); ?></td>
                        <td><?php echo htmlspecialchars($class['location_name'] ?? 'Not specified'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php
include '../includes/footer.php';
?>
