<?php
require_once '../config.php';
check_role(['super_admin']);

$action = $_GET['action'] ?? 'list';
$user_id = $_GET['id'] ?? null;
$error = '';
$success = '';

// Handle POST requests for adding/editing users
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize_input($_POST['full_name']);
    $username = sanitize_input($_POST['username']);
    $email = sanitize_input($_POST['email']);
    $role = sanitize_input($_POST['role']);
    $password = $_POST['password'];
    
    if ($action === 'add') {
        if (empty($password)) {
            $error = 'Password is required for new users.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, role, password) VALUES (?, ?, ?, ?, ?)");
            try {
                $stmt->execute([$full_name, $username, $email, $role, $hashed_password]);
                log_action($pdo, $_SESSION['user_id'], 'add_user', 'users', $pdo->lastInsertId());
                $success = 'User added successfully.';
                $action = 'list'; // Switch back to list view
            } catch (PDOException $e) {
                $error = 'Failed to add user. Username or email may already exist.';
            }
        }
    } elseif ($action === 'edit' && $user_id) {
        $sql = "UPDATE users SET full_name = ?, username = ?, email = ?, role = ? WHERE user_id = ?";
        $params = [$full_name, $username, $email, $role, $user_id];
        
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET full_name = ?, username = ?, email = ?, role = ?, password = ? WHERE user_id = ?";
            $params = [$full_name, $username, $email, $role, $hashed_password, $user_id];
        }
        
        $stmt = $pdo->prepare($sql);
        try {
            $stmt->execute($params);
            log_action($pdo, $_SESSION['user_id'], 'edit_user', 'users', $user_id);
            $success = 'User updated successfully.';
            $action = 'list'; // Switch back to list view
        } catch (PDOException $e) {
            $error = 'Failed to update user. Username or email may already exist.';
        }
    }
}

// Handle delete requests
if ($action === 'delete' && $user_id) {
    if ($user_id == $_SESSION['user_id']) {
        $error = "You cannot delete your own account.";
        $action = 'list';
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        log_action($pdo, $_SESSION['user_id'], 'delete_user', 'users', $user_id);
        $success = 'User deleted successfully.';
        $action = 'list';
    }
}


// Fetch data for views
$users = [];
$user_to_edit = null;

if ($action === 'list') {
    $stmt = $pdo->query("SELECT user_id, full_name, username, email, role, status, created_at FROM users ORDER BY full_name");
    $users = $stmt->fetchAll();
}

if ($action === 'edit' && $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user_to_edit = $stmt->fetch();
    if (!$user_to_edit) {
        $error = 'User not found.';
        $action = 'list';
    }
}


$page_title = 'Manage Users';
include '../includes/header.php';
?>

<div class="card">
    <h1>Manage Users</h1>
    <a href="users.php?action=add" style="display: inline-block; margin-bottom: 20px; background: #28a745; color: white; padding: 10px 15px; border-radius: 5px; text-decoration: none;">+ Add New User</a>

    <?php if ($error) echo "<div class='error'>$error</div>"; ?>
    <?php if ($success) echo "<div class='success'>$success</div>"; ?>
</div>


<?php if ($action === 'list'): ?>
<div class="card">
    <h2>All Users</h2>
    <table>
        <thead>
            <tr>
                <th>Full Name</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Member Since</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
            <tr>
                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                <td><?php echo htmlspecialchars($user['username']); ?></td>
                <td><?php echo htmlspecialchars($user['email']); ?></td>
                <td><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></td>
                <td><?php echo ucfirst($user['status']); ?></td>
                <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                <td class="actions">
                    <a href="?action=edit&id=<?php echo $user['user_id']; ?>">Edit</a>
                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                    <a href="?action=delete&id=<?php echo $user['user_id']; ?>" class="delete" onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>


<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card">
    <h2><?php echo $action === 'add' ? 'Add New User' : 'Edit User'; ?></h2>
    <form method="POST" action="users.php?action=<?php echo $action; ?><?php if ($user_id) echo '&id='.$user_id; ?>">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user_to_edit['full_name'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" value="<?php echo htmlspecialchars($user_to_edit['username'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($user_to_edit['email'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>Role</label>
            <select name="role" required>
                <option value="student" <?php echo ($user_to_edit['role'] ?? '') === 'student' ? 'selected' : ''; ?>>Student</option>
                <option value="teacher" <?php echo ($user_to_edit['role'] ?? '') === 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                <option value="super_admin" <?php echo ($user_to_edit['role'] ?? '') === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
            </select>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" <?php echo $action === 'add' ? 'required' : ''; ?>>
            <?php if ($action === 'edit'): ?><small>Leave blank to keep the current password.</small><?php endif; ?>
        </div>
        
        <button type="submit"><?php echo $action === 'add' ? 'Add User' : 'Update User'; ?></button>
        <a href="users.php" style="display: inline-block; margin-left: 10px; color: #666;">Cancel</a>
    </form>
</div>
<?php endif; ?>


<?php
include '../includes/footer.php';
?>
