<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$pdo = getPDO();
$logs = $pdo->query("SELECT * FROM logs ORDER BY timestamp DESC LIMIT 100")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAPS PQ - Audit Logs</title>
    <link rel="icon" href="assets/img/logo.png">
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <script src="assets/js/jquery.min.js"></script>
</head>
<body>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mt-4">
        <div class="header-container">
            <img src="assets/img/logo.png" class="brand-logo" alt="Logo">
            <h4>LAPS Password Portal - Audit Trail</h4>
        </div>
        <div class="nav-links">
            <a href="index.php">Back to Dashboard</a>
            <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                <a href="admin.php" class="text-warning fw-bold">Admin Config</a>
            <?php endif; ?>
            <a href="#" id="logoutBtn">Logout</a>
        </div>
    </div>
    
    <div class="glass-card">
        <div class="table-responsive">
            <table class="table table-hover table-borderless">
                <thead class="border-bottom border-secondary">
                    <tr>
                        <th>Timestamp</th>
                        <th>Technician</th>
                        <th>Target PC</th>
                        <th>Action</th>
                        <th>Status</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= htmlspecialchars($log['timestamp']) ?></td>
                        <td><?= htmlspecialchars($log['tech_username']) ?></td>
                        <td><?= htmlspecialchars($log['target_pc'] ?: '-') ?></td>
                        <td>
                            <?php if($log['action'] === 'login'): ?>
                                <span class="badge-info">Login</span>
                            <?php else: ?>
                                <span class="badge-info">Query</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if(strpos(strtolower($log['status']), 'success') !== false): ?>
                                <span class="badge-success"><?= htmlspecialchars($log['status']) ?></span>
                            <?php else: ?>
                                <span class="badge-danger"><?= htmlspecialchars($log['status']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted"><small><?= htmlspecialchars($log['ip_address']) ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">No logs found.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    $('#logoutBtn').on('click', function(e) {
        e.preventDefault();
        $.post('api.php', { action: 'logout' }, function() {
            window.location.href = 'index.php';
        });
    });
</script>
</body>
</html>
