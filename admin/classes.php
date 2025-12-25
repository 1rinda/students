<?php
require_once '../config.php';
check_role(['super_admin']);

$action = $_GET['action'] ?? 'list';
$class_id = $_GET['id'] ?? null;
$error = '';
$success = '';

// Handle POST requests for adding/editing classes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_name = sanitize_input($_POST['class_name']);
    $class_code = sanitize_input($_POST['class_code']);
    $teacher_id = filter_input(INPUT_POST, 'teacher_id', FILTER_VALIDATE_INT);
    $location_name = sanitize_input($_POST['location_name']);
    $latitude = filter_input(INPUT_POST, 'latitude', FILTER_VALIDATE_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $longitude = filter_input(INPUT_POST, 'longitude', FILTER_VALIDATE_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $geofence_radius = filter_input(INPUT_POST, 'geofence_radius', FILTER_VALIDATE_INT);

    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO classes (class_name, class_code, teacher_id, location_name, latitude, longitude, geofence_radius) VALUES (?, ?, ?, ?, ?, ?, ?)");
        try {
            $stmt->execute([$class_name, $class_code, $teacher_id, $location_name, $latitude, $longitude, $geofence_radius]);
            log_action($pdo, $_SESSION['user_id'], 'add_class', 'classes', $pdo->lastInsertId());
            $success = 'Class added successfully.';
            $action = 'list';
        } catch (PDOException $e) {
            $error = 'Failed to add class. Class code may already exist.';
        }
    } elseif ($action === 'edit' && $class_id) {
        $stmt = $pdo->prepare("UPDATE classes SET class_name = ?, class_code = ?, teacher_id = ?, location_name = ?, latitude = ?, longitude = ?, geofence_radius = ? WHERE class_id = ?");
        try {
            $stmt->execute([$class_name, $class_code, $teacher_id, $location_name, $latitude, $longitude, $geofence_radius, $class_id]);
            log_action($pdo, $_SESSION['user_id'], 'edit_class', 'classes', $class_id);
            $success = 'Class updated successfully.';
            $action = 'list';
        } catch (PDOException $e) {
            $error = 'Failed to update class. Class code may already exist.';
        }
    }
}

// Handle delete requests
if ($action === 'delete' && $class_id) {
    // Check for dependencies before deleting
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE class_id = ?");
    $stmt->execute([$class_id]);
    if ($stmt->fetchColumn() > 0) {
        $error = 'Cannot delete class. It has students enrolled.';
        $action = 'list';
    } else {
        $stmt = $pdo->prepare("DELETE FROM classes WHERE class_id = ?");
        $stmt->execute([$class_id]);
        log_action($pdo, $_SESSION['user_id'], 'delete_class', 'classes', $class_id);
        $success = 'Class deleted successfully.';
        $action = 'list';
    }
}

// Fetch data for views
$classes = [];
$class_to_edit = null;
$teachers = [];

// Fetch teachers for the dropdown
$stmt_teachers = $pdo->query("SELECT user_id, full_name FROM users WHERE role = 'teacher' ORDER BY full_name");
$teachers = $stmt_teachers->fetchAll();

if ($action === 'list') {
    $stmt = $pdo->query("
        SELECT c.*, u.full_name as teacher_name 
        FROM classes c
        LEFT JOIN users u ON c.teacher_id = u.user_id
        ORDER BY c.class_name
    ");
    $classes = $stmt->fetchAll();
}

if ($action === 'edit' && $class_id) {
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE class_id = ?");
    $stmt->execute([$class_id]);
    $class_to_edit = $stmt->fetch();
    if (!$class_to_edit) {
        $error = 'Class not found.';
        $action = 'list';
    }
}

$page_title = 'Manage Classes';
include '../includes/header.php';
?>

<div class="card">
    <h1>Manage Classes</h1>
    <a href="classes.php?action=add" style="display: inline-block; margin-bottom: 20px; background: #28a745; color: white; padding: 10px 15px; border-radius: 5px; text-decoration: none;">+ Add New Class</a>
    <?php if ($error) echo "<div class='error'>$error</div>"; ?>
    <?php if ($success) echo "<div class='success'>$success</div>"; ?>
</div>

<?php if ($action === 'list'): ?>
<div class="card">
    <h2>All Classes</h2>
    <table>
        <thead>
            <tr>
                <th>Class Name</th>
                <th>Class Code</th>
                <th>Teacher</th>
                <th>Location</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($classes as $class): ?>
            <tr>
                <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                <td><?php echo htmlspecialchars($class['class_code']); ?></td>
                <td><?php echo htmlspecialchars($class['teacher_name'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($class['location_name'] ?? 'N/A'); ?></td>
                <td class="actions">
                    <a href="?action=edit&id=<?php echo $class['class_id']; ?>">Edit</a>
                    <a href="?action=delete&id=<?php echo $class['class_id']; ?>" class="delete" onclick="return confirm('Are you sure you want to delete this class?');">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card">
    <h2><?php echo $action === 'add' ? 'Add New Class' : 'Edit Class'; ?></h2>
    <form method="POST" action="classes.php?action=<?php echo $action; ?><?php if ($class_id) echo '&id='.$class_id; ?>">
        <div class="form-group">
            <label>Class Name</label>
            <input type="text" name="class_name" value="<?php echo htmlspecialchars($class_to_edit['class_name'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>Class Code</label>
            <input type="text" name="class_code" value="<?php echo htmlspecialchars($class_to_edit['class_code'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>Teacher</label>
            <select name="teacher_id" required>
                <option value="">-- Select Teacher --</option>
                <?php foreach ($teachers as $teacher): ?>
                    <option value="<?php echo $teacher['user_id']; ?>" <?php echo (($class_to_edit['teacher_id'] ?? '') == $teacher['user_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($teacher['full_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <hr style="margin: 20px 0;">
        <div class="form-group">
            <label>Location Name (e.g., Room 101)</label>
            <input type="text" name="location_name" value="<?php echo htmlspecialchars($class_to_edit['location_name'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Default Latitude</label>
            <input type="text" name="latitude" value="<?php echo htmlspecialchars($class_to_edit['latitude'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Default Longitude</label>
            <input type="text" name="longitude" value="<?php echo htmlspecialchars($class_to_edit['longitude'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Default Geofence Radius (meters)</label>
            <input type="number" name="geofence_radius" value="<?php echo htmlspecialchars($class_to_edit['geofence_radius'] ?? '100'); ?>" required>
        </div>
        <button type="submit"><?php echo $action === 'add' ? 'Add Class' : 'Update Class'; ?></button>
        <a href="classes.php" style="display: inline-block; margin-left: 10px; color: #666;">Cancel</a>
    </form>
</div>
<?php endif; ?>

<?php
include '../includes/footer.php';
?>
