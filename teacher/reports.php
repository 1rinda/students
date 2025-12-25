<?php
require_once '../config.php';
check_role(['teacher']);

$page_title = 'My Reports';
include '../includes/header.php';
?>

<div class="card">
    <h1>My Reports</h1>
    <p>This feature allows teachers to generate detailed reports for their classes.</p>
    <p>Functionality to be added soon.</p>
    
    <!-- Example of potential report options -->
    <div style="margin-top: 30px;">
        <h3>Example Report Options:</h3>
        <ul>
            <li>Weekly attendance summary for a class.</li>
            <li>Student attendance profile across all sessions.</li>
            <li>List of frequently late students.</li>
        </ul>
    </div>
</div>

<?php
include '../includes/footer.php';
?>
