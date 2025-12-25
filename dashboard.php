<?php
require_once 'config.php';
check_auth();

$role = $_SESSION['role'];

// Get dashboard statistics
$stats = [];

if ($role === 'super_admin') {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
    $stats['students'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'");
    $stats['teachers'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM classes WHERE status = 'active'");
    $stats['classes'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM study_sessions WHERE DATE(start_time) = CURDATE()");
    $stats['today_sessions'] = $stmt->fetch()['count'];
}

if ($role === 'teacher') {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM classes WHERE teacher_id = ? AND status = 'active'");
    $stmt->execute([$_SESSION['user_id']]);
    $stats['my_classes'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM study_sessions 
        WHERE teacher_id = ? AND DATE(start_time) = CURDATE()
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $stats['today_sessions'] = $stmt->fetch()['count'];
}

if ($role === 'student') {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM enrollments WHERE student_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $stats['my_classes'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM attendance 
        WHERE student_id = ? AND DATE(check_in_time) = CURDATE()
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $stats['today_attendance'] = $stmt->fetch()['count'];
}

$page_title = 'Dashboard';
include 'includes/header.php';
?>

<div class="welcome">
    <h1>Welcome, <?php echo $_SESSION['full_name']; ?>!</h1>
    <p>Today is <?php echo date('l, F j, Y'); ?></p>
</div>

<div class="stats-grid">
    <?php foreach ($stats as $key => $value): ?>
        <div class="stat-card">
            <h3><?php echo ucwords(str_replace('_', ' ', $key)); ?></h3>
            <div class="number"><?php echo $value; ?></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="menu-grid">
    <?php if ($role === 'super_admin'): ?>
        <a href="admin/users.php" class="menu-item">
            <div class="icon">👥</div>
            <h3>Manage Users</h3>
        </a>
        <a href="admin/classes.php" class="menu-item">
            <div class="icon">📚</div>
            <h3>Manage Classes</h3>
        </a>
        <a href="admin/reports.php" class="menu-item">
            <div class="icon">📊</div>
            <h3>Reports</h3>
        </a>
        <a href="admin/logs.php" class="menu-item">
            <div class="icon">📋</div>
            <h3>System Logs</h3>
        </a>
    <?php elseif ($role === 'teacher'): ?>
        <a href="teacher/sessions.php" class="menu-item">
            <div class="icon">📅</div>
            <h3>My Sessions</h3>
        </a>
        <a href="teacher/generate_qr.php" class="menu-item">
            <div class="icon">⬜</div>
            <h3>Generate QR Code</h3>
        </a>
        <a href="teacher/attendance.php" class="menu-item">
            <div class="icon">✅</div>
            <h3>View Attendance</h3>
        </a>
        <a href="teacher/reports.php" class="menu-item">
            <div class="icon">📊</div>
            <h3>Reports</h3>
        </a>
    <?php elseif ($role === 'student'): ?>
        <a href="student/scan_qr.php" class="menu-item">
            <div class="icon">📷</div>
            <h3>Scan QR Code</h3>
        </a>
        <a href="student/my_attendance.php" class="menu-item">
            <div class="icon">📋</div>
            <h3>My Attendance</h3>
        </a>
        <a href="student/classes.php" class="menu-item">
            <div class="icon">📚</div>
            <h3>My Classes</h3>
        </a>
    <?php endif; ?>
</div>

<?php
include 'includes/footer.php';
?>
