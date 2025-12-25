<?php
header('Content-Type: application/json');
require_once '../config.php';

// Ensure the user is a logged-in student
check_role(['student']);

$response = [
    'success' => false,
    'message' => 'An unknown error occurred.'
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

// Get POST data
$qr_code = $_POST['qr_code'] ?? null;
$latitude = $_POST['latitude'] ?? null;
$longitude = $_POST['longitude'] ?? null;
$device_info = $_POST['device_info'] ?? 'Unknown Device';
$student_id = $_SESSION['user_id'];

if (!$qr_code || !$latitude || !$longitude) {
    $response['message'] = 'Missing required data (QR code or location).';
    echo json_encode($response);
    exit;
}

try {
    // 1. Find the study session using the QR code
    $stmt = $pdo->prepare("SELECT * FROM study_sessions WHERE qr_code = ?");
    $stmt->execute([$qr_code]);
    $session = $stmt->fetch();

    if (!$session) {
        $response['message'] = 'Invalid or expired QR code.';
        echo json_encode($response);
        exit;
    }
    
    $session_id = $session['session_id'];

    // 2. Check if the session is currently active
    $now = new DateTime();
    $start_time = new DateTime($session['start_time']);
    $end_time = new DateTime($session['end_time']);

    if ($now < $start_time || $now > $end_time || $session['status'] !== 'active') {
        $response['message'] = 'This study session is not currently active.';
        echo json_encode($response);
        exit;
    }

    // 3. Check if the student is enrolled in the class for this session
    $stmt = $pdo->prepare("SELECT * FROM enrollments WHERE student_id = ? AND class_id = ?");
    $stmt->execute([$student_id, $session['class_id']]);
    if ($stmt->rowCount() === 0) {
        $response['message'] = 'You are not enrolled in this class.';
        echo json_encode($response);
        exit;
    }

    // 4. Check if attendance has already been recorded
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE session_id = ? AND student_id = ?");
    $stmt->execute([$session_id, $student_id]);
    if ($stmt->rowCount() > 0) {
        $response['message'] = 'Your attendance has already been recorded for this session.';
        $response['success'] = true; // Still a success, just idempotent
        echo json_encode($response);
        exit;
    }

    // 5. Geofencing Validation
    $distance = calculate_distance(
        $latitude, $longitude,
        $session['latitude'], $session['longitude']
    );
    
    if ($distance > $session['geofence_radius']) {
        $response['message'] = sprintf(
            'You are too far from the session location. You are %.0f meters away, but the limit is %d meters.',
            $distance,
            $session['geofence_radius']
        );
        // Optional: log this failed attempt
        log_action($pdo, $student_id, 'geofence_fail', 'attendance', null, json_encode(['distance' => $distance]));
        echo json_encode($response);
        exit;
    }

    // 6. Determine attendance status (e.g., 'present' or 'late')
    $lateness_threshold = 15; // minutes
    $minutes_late = ($now->getTimestamp() - $start_time->getTimestamp()) / 60;
    $attendance_status = ($minutes_late > $lateness_threshold) ? 'late' : 'present';

    // 7. Insert the attendance record
    $stmt = $pdo->prepare("
        INSERT INTO attendance (session_id, student_id, check_in_time, latitude, longitude, distance_from_session, device_info, status)
        VALUES (?, ?, NOW(), ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $session_id,
        $student_id,
        $latitude,
        $longitude,
        round($distance, 2),
        sanitize_input($device_info),
        $attendance_status
    ]);
    
    if ($stmt->rowCount() > 0) {
        $response['success'] = true;
        $response['message'] = "Attendance successfully recorded as '{$attendance_status}'! You were ". round($distance, 2) ." meters away from the session point.";
        log_action($pdo, $student_id, 'record_attendance', 'attendance', $pdo->lastInsertId());
    } else {
        $response['message'] = 'Failed to save attendance record.';
    }

} catch (PDOException $e) {
    // Log the real error for the admin, but show a generic message to the user
    error_log("Attendance API Error: " . $e->getMessage());
    $response['message'] = 'A server error occurred. Please try again later.';
}

echo json_encode($response);
?>
