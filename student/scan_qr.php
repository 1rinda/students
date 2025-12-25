<?php
require_once '../config.php';
check_role(['student']);

$page_title = 'Scan QR Code';
include '../includes/header.php';
?>

<div class="card">
    <h1>Scan Attendance QR Code</h1>
    <p>Place the QR code provided by your teacher in front of the camera.</p>
    
    <div id="qr-reader"></div>
    
    <div id="scan-result" style="text-align: center; margin-top: 20px;"></div>
</div>

<!-- Include the html5-qrcode library -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const resultContainer = document.getElementById('scan-result');
    let userLatitude = null;
    let userLongitude = null;
    let isSubmitting = false;

    // 1. Get User's Geolocation
    function getLocation() {
        resultContainer.innerHTML = '<p>Getting your location...</p>';
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    userLatitude = position.coords.latitude;
                    userLongitude = position.coords.longitude;
                    resultContainer.innerHTML = '<p>Location acquired. Ready to scan.</p>';
                },
                () => {
                    resultContainer.innerHTML = '<p class="error">Location access denied. Please enable location services in your browser to continue.</p>';
                }
            );
        } else {
            resultContainer.innerHTML = '<p class="error">Geolocation is not supported by this browser.</p>';
        }
    }

    // 2. Handle QR Code Scan Success
    function onScanSuccess(decodedText, decodedResult) {
        if (isSubmitting) return;

        // Assuming the QR code text is the JSON string we created
        try {
            const qrData = JSON.parse(decodedText);
            
            if (qrData.qr_code && qrData.session_id) {
                isSubmitting = true;
                html5QrcodeScanner.clear(); // Stop scanning
                resultContainer.innerHTML = `<p>QR Code detected. Verifying attendance for session ${qrData.session_id}...</p>`;
                
                // 3. Send data to the server
                sendAttendanceData(qrData.qr_code);

            } else {
                resultContainer.innerHTML = '<p class="error">Invalid QR Code format.</p>';
            }
        } catch (e) {
            resultContainer.innerHTML = '<p class="error">Not a valid attendance QR Code.</p>';
        }
    }

    function onScanFailure(error) {
        // This function is called when no QR code is found.
        // We can ignore it to allow for continuous scanning.
    }

    // 4. Send Data via AJAX
    function sendAttendanceData(qrCode) {
        if (!userLatitude || !userLongitude) {
            resultContainer.innerHTML = '<p class="error">Could not submit attendance. Your location is missing.</p>';
            isSubmitting = false;
            return;
        }

        const formData = new FormData();
        formData.append('qr_code', qrCode);
        formData.append('latitude', userLatitude);
        formData.append('longitude', userLongitude);
        formData.append('device_info', navigator.userAgent);

        fetch('../api/attendance.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                resultContainer.innerHTML = `<div class="success">${data.message}</div>`;
            } else {
                resultContainer.innerHTML = `<div class="error">${data.message}</div>`;
                // Optionally, restart the scanner
                // html5QrcodeScanner.render(onScanSuccess, onScanFailure);
            }
        })
        .catch(error => {
            resultContainer.innerHTML = `<div class="error">An error occurred: ${error}</div>`;
        })
        .finally(() => {
            isSubmitting = false; // Allow for another scan attempt if needed
        });
    }


    // 5. Initialize the Scanner
    // This method will reference prefixed `html5-qrcode-button` IDs.
    const html5QrcodeScanner = new Html5QrcodeScanner(
        "qr-reader", 
        { fps: 10, qrbox: { width: 250, height: 250 } },
        /* verbose= */ false
    );
    
    html5QrcodeScanner.render(onScanSuccess, onScanFailure);
    getLocation(); // Get location as soon as the page loads
});
</script>

<?php
include '../includes/footer.php';
?>
