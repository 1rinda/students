<?php
require_once '../config.php';
check_role(['super_admin']);

$page_title = 'Reports';
include '../includes/header.php';

// Report selection
$report_type = $_GET['report'] ?? null;
$report_data = [];
$report_headers = [];

// Date filter
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');


if ($report_type) {
    switch ($report_type) {
        case 'attendance_by_class':
            $report_headers = ['Class Name', 'Total Sessions', 'Total Attendance', 'Attendance Rate'];
            $stmt = $pdo->prepare("
                SELECT 
                    c.class_name,
                    COUNT(DISTINCT s.session_id) as total_sessions,
                    COUNT(a.attendance_id) as total_attendance,
                    (COUNT(a.attendance_id) / (COUNT(DISTINCT s.session_id) * (SELECT COUNT(*) FROM enrollments WHERE class_id = c.class_id))) * 100 as attendance_rate
                FROM classes c
                LEFT JOIN study_sessions s ON c.class_id = s.class_id AND s.start_time BETWEEN :start_date AND :end_date
                LEFT JOIN attendance a ON s.session_id = a.session_id
                GROUP BY c.class_id
                ORDER BY c.class_name
            ");
            $stmt->execute([':start_date' => $start_date . ' 00:00:00', ':end_date' => $end_date . ' 23:59:59']);
            $report_data = $stmt->fetchAll();
            // Format the rate
            foreach ($report_data as &$row) {
                $row['attendance_rate'] = round($row['attendance_rate'] ?? 0, 2) . '%';
            }
            unset($row);
            break;

        case 'absentees':
            $report_headers = ['Student Name', 'Student Email', 'Class Name', 'Session Name', 'Session Date'];
            $stmt = $pdo->prepare("
                SELECT u.full_name, u.email, c.class_name, s.session_name, s.start_time
                FROM enrollments e
                JOIN users u ON e.student_id = u.user_id
                JOIN study_sessions s ON e.class_id = s.class_id
                JOIN classes c ON s.class_id = c.class_id
                WHERE s.start_time BETWEEN :start_date AND :end_date
                  AND NOT EXISTS (
                    SELECT 1 FROM attendance a 
                    WHERE a.session_id = s.session_id AND a.student_id = e.student_id
                  )
                ORDER BY s.start_time DESC, u.full_name
            ");
            $stmt->execute([':start_date' => $start_date . ' 00:00:00', ':end_date' => $end_date . ' 23:59:59']);
            $report_data = $stmt->fetchAll();
            break;
    }
}

// Handle CSV Export
if (isset($_GET['export']) && $report_type && !empty($report_data)) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $report_type . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, $report_headers);
    
    foreach ($report_data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

?>

<div class="card">
    <h1>System Reports</h1>
    <p>Select a report type and a date range to generate a report.</p>

    <form method="GET" action="reports.php">
        <div style="display: flex; gap: 20px; align-items: flex-end; margin-bottom: 20px;">
            <div class="form-group">
                <label for="report">Report Type</label>
                <select name="report" id="report" required>
                    <option value="">-- Select Report --</option>
                    <option value="attendance_by_class" <?php echo $report_type === 'attendance_by_class' ? 'selected' : ''; ?>>Overall Attendance by Class</option>
                    <option value="absentees" <?php echo $report_type === 'absentees' ? 'selected' : ''; ?>>Absentees by Session</option>
                </select>
            </div>
            <div class="form-group">
                <label for="start_date">Start Date</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div class="form-group">
                <label for="end_date">End Date</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>">
            </div>
            <div class="form-group">
                <button type="submit" style="width: auto; padding: 10px 20px;">Generate</button>
            </div>
        </div>
    </form>
</div>

<?php if ($report_type && !empty($report_data)): ?>
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Report Results: <?php echo ucwords(str_replace('_', ' ', $report_type)); ?></h2>
        <a href="?<?php echo http_build_query($_GET); ?>&export=true" style="background: #17a2b8; color: white; padding: 10px 15px; border-radius: 5px; text-decoration: none;">Export to CSV</a>
    </div>

    <table>
        <thead>
            <tr>
                <?php foreach ($report_headers as $header): ?>
                    <th><?php echo $header; ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($report_data as $row): ?>
                <tr>
                    <?php foreach ($row as $cell): ?>
                        <td><?php echo htmlspecialchars($cell); ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php elseif ($report_type): ?>
<div class="card">
    <h2>Report Results</h2>
    <p>No data found for the selected criteria.</p>
</div>
<?php endif; ?>

<?php
include '../includes/footer.php';
?>
