<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'school_attendance');

// Application configuration
define('APP_NAME', 'School Attendance System');
define('APP_URL', 'http://localhost/students');
define('TIMEZONE', 'Africa/Kampala');

date_default_timezone_set(TIMEZONE);

// Database connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Security functions
function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function check_auth() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
}

function check_role($allowed_roles) {
    check_auth();
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        die('Access denied');
    }
}

// Sign-in helper that supports bcrypt and legacy hashes/plaintext.
function sign_in($pdo, $username, $password) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        return false;
    }

    $stored = $user['password'];

    // 1) Primary: bcrypt via password_verify
    if (password_verify($password, $stored)) {
        return $user;
    }

    // 2) Legacy plain-text stored password (not recommended) - upgrade on success
    if ($password === $stored) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $upd->execute([$newHash, $user['user_id']]);
        $user['password'] = $newHash;
        return $user;
    }

    // 3) Legacy md5 hash - upgrade on success
    if (md5($password) === $stored) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $upd->execute([$newHash, $user['user_id']]);
        $user['password'] = $newHash;
        return $user;
    }

    return false;
}
function log_action($pdo, $user_id, $action, $table_name = null, $record_id = null, $old_value = null, $new_value = null) {
    $stmt = $pdo->prepare("
        INSERT INTO system_logs (user_id, action, table_name, record_id, old_value, new_value, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $user_id,
        $action,
        $table_name,
        $record_id,
        $old_value,
        $new_value,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
}

// Calculate distance between two coordinates (Haversine formula)
function calculate_distance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371000; // meters
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earth_radius * $c; // Distance in meters
}
?>