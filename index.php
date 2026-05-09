<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAPS PQ - Password Query Portal</title>
    <link rel="icon" href="assets/img/logo.png">
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <script src="assets/js/jquery.min.js"></script>
</head>
<body>

<div class="container">
    <?php if (!isset($_SESSION['user'])): ?>
    <!-- Login Form -->
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="glass-card">
                <h3 class="text-center mb-4">LAPS PQ Access</h3>
                <div id="loginAlert" class="alert alert-danger d-none"></div>
                <form id="loginForm">
                    <div class="mb-3">
                        <label class="form-label">AD Username</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-brand w-100" id="loginBtn">Authenticate</button>
                </form>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Dashboard -->
    <div class="d-flex justify-content-between align-items-center mt-4">
        <div class="header-container">
            <img src="assets/img/logo.png" class="brand-logo" alt="Logo">
            <h4>LAPS Password Portal</h4>
        </div>
        <div class="nav-links">
            <span class="text-muted">Tech: <?= htmlspecialchars($_SESSION['user']) ?></span>
            <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                <a href="admin.php" class="text-warning fw-bold">Admin Config</a>
            <?php endif; ?>
            <a href="audit.php">Audit Logs</a>
            <a href="#" id="logoutBtn">Logout</a>
        </div>
    </div>
    
    <div class="row justify-content-center mt-4">
        <div class="col-md-8">
            <div class="glass-card">
                <h5>Query PC LAPS Password</h5>
                <form id="queryForm" class="mt-4">
                    <div class="input-group mb-3">
                        <input type="text" class="form-control form-control-lg" name="target_pc" placeholder="Enter Computer Name (e.g. PC-123)" required>
                        <button class="btn btn-brand" type="submit" id="queryBtn">Retrieve Password</button>
                    </div>
                </form>
                
                <div id="queryAlert" class="alert alert-danger d-none mt-3"></div>
                
                <div id="resultContainer" class="mt-4 text-center d-none">
                    <p class="text-muted mb-1">Local Admin Password for <span id="resTarget"></span></p>
                    <div class="p-3 bg-dark rounded border border-secondary">
                        <span id="passwordResult" class="user-select-all"></span>
                    </div>
                    <p class="text-danger small mt-2">Do not save this password elsewhere. Action has been logged.</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
