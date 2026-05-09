<?php
// api.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/laps.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'login') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $result = authenticate($username, $password);
    echo json_encode($result);
    exit;
}

if ($action === 'logout') {
    $user = $_SESSION['user'] ?? 'unknown';
    logAction($user, null, 'logout', 'success');
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}

// All actions below require authentication
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($action === 'query') {
    $target_pc = $_POST['target_pc'] ?? '';
    $result = getLapsPassword($_SESSION['user'], $target_pc);
    echo json_encode($result);
    exit;
}

// Ensure is_admin is checked for the rest of endpoints
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Admin role required.']);
    exit;
}

if ($action === 'get_users') {
    $pdo = getPDO();
    $stmt = $pdo->query("SELECT id, username, is_admin, failed_attempts, lock_expiry FROM users ORDER BY username ASC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'users' => $users]);
    exit;
}

if ($action === 'add_user') {
    $username = $_POST['username'] ?? '';
    if (empty($username)) {
        echo json_encode(['success' => false, 'message' => 'Username required.']);
        exit;
    }
    $pdo = getPDO();
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (username) VALUES (?)");
    $stmt->execute([$username]);
    if ($stmt->rowCount() > 0) {
        logAction($_SESSION['user'], null, 'Admin', "Added user: $username");
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'User already exists.']);
    }
    exit;
}

if ($action === 'delete_user') {
    $uid = $_POST['id'] ?? '';
    $pdo = getPDO();
    // Cannot delete self
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$uid]);
    $u = $stmt->fetch();
    if ($u && $u['username'] === $_SESSION['user']) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete yourself.']);
        exit;
    }
    
    $target_username = $u ? $u['username'] : "ID $uid";
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$uid]);
    logAction($_SESSION['user'], null, 'Admin', "Deleted user: $target_username");
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'toggle_admin') {
    $uid = $_POST['id'] ?? '';
    $is_admin = (int)($_POST['is_admin'] ?? 0);
    $pdo = getPDO();
    
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$uid]);
    $u = $stmt->fetch();
    if ($u && $u['username'] === $_SESSION['user']) {
        echo json_encode(['success' => false, 'message' => 'Cannot strip your own admin role.']);
        exit;
    }
    
    $stmt = $pdo->prepare("UPDATE users SET is_admin = ? WHERE id = ?");
    $stmt->execute([$is_admin, $uid]);
    logAction($_SESSION['user'], null, 'Admin', "Changed admin status for user ID: $uid to $is_admin");
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'get_settings') {
    echo json_encode(['success' => true, 'settings' => getSettings()]);
    exit;
}

if ($action === 'save_settings') {
    $settings = $_POST['settings'] ?? [];
    $pdo = getPDO();
    $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
    foreach ($settings as $key => $val) {
        $stmt->execute([$val, $key]);
    }
    logAction($_SESSION['user'], null, 'Admin', "Updated system configuration");
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'test_email') {
    require_once __DIR__ . '/includes/logger.php';
    logAction($_SESSION['user'], null, 'Test Email', 'Triggered test email from Admin portal');
    echo json_encode(['success' => true, 'message' => 'Test email triggered! Please check your inbox.']);
    exit;
}

if ($action === 'get_ous') {
    $pdo = getPDO();
    $stmt = $pdo->query("SELECT id, ou_path, description FROM ous ORDER BY ou_path ASC");
    $ous = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'ous' => $ous]);
    exit;
}

if ($action === 'add_ou') {
    $ou_path = $_POST['ou_path'] ?? '';
    $description = $_POST['description'] ?? '';
    if (empty($ou_path)) {
        echo json_encode(['success' => false, 'message' => 'OU Path is required.']);
        exit;
    }
    $pdo = getPDO();
    try {
        $stmt = $pdo->prepare("INSERT INTO ous (ou_path, description) VALUES (?, ?)");
        $stmt->execute([$ou_path, $description]);
        logAction($_SESSION['user'], null, 'Admin', "Added OU: $ou_path");
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062 || $e->getCode() == 23000) {
            echo json_encode(['success' => false, 'message' => 'OU already exists.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error.']);
        }
    }
    exit;
}

if ($action === 'delete_ou') {
    $id = $_POST['id'] ?? '';
    $pdo = getPDO();
    
    $stmt = $pdo->prepare("SELECT ou_path FROM ous WHERE id = ?");
    $stmt->execute([$id]);
    $ou = $stmt->fetch();
    $target_ou = $ou ? $ou['ou_path'] : "ID $id";

    $stmt = $pdo->prepare("DELETE FROM ous WHERE id = ?");
    $stmt->execute([$id]);
    logAction($_SESSION['user'], null, 'Admin', "Deleted OU: $target_ou");
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'get_user_ous') {
    $user_id = $_POST['user_id'] ?? '';
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT ou_id FROM user_ous WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $ous = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode(['success' => true, 'ous' => $ous]);
    exit;
}

if ($action === 'save_user_ous') {
    $user_id = $_POST['user_id'] ?? '';
    $ou_ids = $_POST['ou_ids'] ?? [];
    if (!is_array($ou_ids)) $ou_ids = [];
    
    $pdo = getPDO();
    
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $u = $stmt->fetch();
    $target_username = $u ? $u['username'] : "ID $user_id";
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("DELETE FROM user_ous WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        $stmt = $pdo->prepare("INSERT INTO user_ous (user_id, ou_id) VALUES (?, ?)");
        foreach ($ou_ids as $ou_id) {
            $stmt->execute([$user_id, $ou_id]);
        }
        $pdo->commit();
        logAction($_SESSION['user'], null, 'Admin', "Updated OUs for user: $target_username");
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Failed to save OUs.']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
