<?php
require_once '../config.php';
check_role(['super_admin']);

$page_title = 'System Logs';

// Fetch system logs
$stmt = $pdo->query("
    SELECT l.*, u.username 
    FROM system_logs l
    LEFT JOIN users u ON l.user_id = u.user_id
    ORDER BY l.created_at DESC
    LIMIT 200
");
$logs = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="card">
    <h1>System Activity Logs</h1>
    <p>Showing the last 200 actions performed in the system.</p>
    
    <table>
        <thead>
            <tr>
                <th>Timestamp</th>
                <th>User</th>
                <th>Action</th>
                <th>Table</th>
                <th>Record ID</th>
                <th>IP Address</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?php echo $log['created_at']; ?></td>
                    <td><?php echo htmlspecialchars($log['username'] ?? 'System'); ?></td>
                    <td><?php echo htmlspecialchars($log['action']); ?></td>
                    <td><?php echo htmlspecialchars($log['table_name']); ?></td>
                    <td><?php echo htmlspecialchars($log['record_id']); ?></td>
                    <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
include '../includes/footer.php';
?>
