<?php
require_once '../config.php';
check_role(['teacher']);

$message = '';
$qr_data = null;

// Get teacher's classes
$stmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id = ? AND status = 'active'");
$stmt->execute([$_SESSION['user_id']]);
$classes = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_id = $_POST['class_id'];
    $session_name = sanitize_input($_POST['session_name']);
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];
    $geofence_radius = intval($_POST['geofence_radius']);
    
    // Generate unique QR code data
    $qr_code = bin2hex(random_bytes(16));
    
    $stmt = $pdo->prepare("
        INSERT INTO study_sessions (class_id, teacher_id, session_name, qr_code, start_time, end_time, latitude, longitude, geofence_radius, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");
    
    $stmt->execute([
        $class_id,
        $_SESSION['user_id'],
        $session_name,
        $qr_code,
        $start_time,
        $end_time,
        $latitude,
        $longitude,
        $geofence_radius
    ]);
    
    $session_id = $pdo->lastInsertId();
    
    log_action($pdo, $_SESSION['user_id'], 'create_session', 'study_sessions', $session_id);
    
    $qr_data = [
        'session_id' => $session_id,
        'qr_code' => $qr_code,
        'class_id' => $class_id,
        'start_time' => $start_time,
        'end_time' => $end_time
    ];
    
    $message = 'Session created successfully! QR Code generated below.';
}

$page_title = 'Generate QR Code';
include '../includes/header.php';
?>

<div class="card">
    <h1>Generate Session QR Code</h1>
    
    <?php if ($message && !$qr_data): ?>
        <div class="error"><?php echo $message; ?></div>
    <?php elseif ($message && $qr_data): ?>
        <div class="success"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST" id="session-form">
        <div class="form-group">
            <label for="class_id">Class</label>
            <select name="class_id" id="class_id" required>
                <option value="">-- Select a Class --</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['class_id']; ?>" 
                            data-lat="<?php echo $class['latitude']; ?>" 
                            data-lon="<?php echo $class['longitude']; ?>"
                            data-radius="<?php echo $class['geofence_radius']; ?>">
                        <?php echo htmlspecialchars($class['class_name']); ?> (<?php echo htmlspecialchars($class['class_code']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="session_name">Session Name</label>
            <input type="text" name="session_name" id="session_name" required value="New Study Session">
        </div>

        <div class="form-group">
            <label for="start_time">Start Time</label>
            <input type="datetime-local" name="start_time" id="start_time" required>
        </div>
        
        <div class="form-group">
            <label for="end_time">End Time</label>
            <input type="datetime-local" name="end_time" id="end_time" required>
        </div>

        <hr style="margin: 20px 0;">

        <div class="form-group">
            <label for="latitude">Session Latitude</label>
            <input type="text" name="latitude" id="latitude" required>
        </div>

        <div class="form-group">
            <label for="longitude">Session Longitude</label>
            <input type="text" name="longitude" id="longitude" required>
        </div>

        <div class="form-group">
            <label for="geofence_radius">Geofence Radius (meters)</label>
            <input type="number" name="geofence_radius" id="geofence_radius" value="100" required>
        </div>
        
        <button type="button" class="location-btn" id="autofill-location">Use My Current Location</button>
        <p style="font-size: 12px; color: #666;">Autofills location based on your device's GPS. The class's default location will be used if a selection is made from the dropdown.</p>

        <hr style="margin: 20px 0;">
        
        <button type="submit">Generate QR Code</button>
    </form>
</div>

<?php if ($qr_data): ?>
<div class="card qr-display">
    <h2><?php echo htmlspecialchars($session_name); ?></h2>
    <div class="qr-code" id="qrcode"></div>
    <p>Scan this code to mark your attendance.</p>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Set default start/end times
        const now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        document.getElementById('start_time').value = now.toISOString().slice(0,16);
        now.setHours(now.getHours() + 1);
        document.getElementById('end_time').value = now.toISOString().slice(0,16);

        // Autofill location from selected class
        document.getElementById('class_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const lat = selectedOption.getAttribute('data-lat');
            const lon = selectedOption.getAttribute('data-lon');
            const radius = selectedOption.getAttribute('data-radius');
            if (lat && lon) {
                document.getElementById('latitude').value = lat;
                document.getElementById('longitude').value = lon;
                document.getElementById('geofence_radius').value = radius || 100;
            }
        });

        // Autofill location from browser GPS
        document.getElementById('autofill-location').addEventListener('click', function() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    document.getElementById('latitude').value = position.coords.latitude.toFixed(8);
                    document.getElementById('longitude').value = position.coords.longitude.toFixed(8);
                    alert('Location autofilled!');
                }, function(error) {
                    alert('Error getting location: ' + error.message);
                });
            } else {
                alert('Geolocation is not supported by this browser.');
            }
        });

        // Generate QR Code if data is available
        <?php if ($qr_data): ?>
            new QRCode(document.getElementById("qrcode"), {
                text: JSON.stringify(<?php echo json_encode($qr_data); ?>),
                width: 256,
                height: 256,
                colorDark : "#000000",
                colorLight : "#ffffff",
                correctLevel : QRCode.CorrectLevel.H
            });
            // Scroll to the QR code
            document.getElementById('qrcode').scrollIntoView({ behavior: 'smooth' });
        <?php endif; ?>
    });
</script>

<?php
include '../includes/footer.php';
?>
