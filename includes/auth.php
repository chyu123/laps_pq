<?php
// includes/auth.php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/logger.php';

function isIpLocked($ip) {
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT lock_expiry FROM locked_ips WHERE ip_address = ? AND lock_expiry > NOW()");
    $stmt->execute([$ip]);
    return $stmt->fetch() !== false;
}

function isUserLocked($username) {
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT lock_expiry FROM users WHERE username = ? AND lock_expiry > NOW()");
    $stmt->execute([$username]);
    return $stmt->fetch() !== false;
}

function recordFailedLogin($username, $ip) {
    $pdo = getPDO();
    
    // User level fail
    $stmt = $pdo->prepare("UPDATE users SET failed_attempts = failed_attempts + 1 WHERE username = ?");
    $stmt->execute([$username]);
    
    // IP level fail
    $stmt = $pdo->prepare("INSERT INTO locked_ips (ip_address, failed_attempts) VALUES (?, 1) ON DUPLICATE KEY UPDATE failed_attempts = failed_attempts + 1");
    $stmt->execute([$ip]);
    
    // Check if we need to lock User
    $stmt = $pdo->prepare("SELECT failed_attempts FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if (($row = $stmt->fetch()) && $row['failed_attempts'] >= 3) {
        $pdo->prepare("UPDATE users SET lock_expiry = DATE_ADD(NOW(), INTERVAL 15 MINUTE), failed_attempts = 0 WHERE username = ?")->execute([$username]);
        logAction($username, null, 'Account Lockout', 'System locked user');
    }
    
    // Check if we need to lock IP
    $stmt = $pdo->prepare("SELECT failed_attempts FROM locked_ips WHERE ip_address = ?");
    $stmt->execute([$ip]);
    if (($row = $stmt->fetch()) && $row['failed_attempts'] >= 3) {
        $pdo->prepare("UPDATE locked_ips SET lock_expiry = DATE_ADD(NOW(), INTERVAL 15 MINUTE), failed_attempts = 0 WHERE ip_address = ?")->execute([$ip]);
        logAction($username, null, 'IP Lockout', "System locked IP: $ip");
    }
}

function clearFailedLogins($username, $ip) {
    $pdo = getPDO();
    $pdo->prepare("UPDATE users SET failed_attempts = 0, lock_expiry = NULL WHERE username = ?")->execute([$username]);
    $pdo->prepare("UPDATE locked_ips SET failed_attempts = 0, lock_expiry = NULL WHERE ip_address = ?")->execute([$ip]);
}

function authenticate($username, $password) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    
    if (isIpLocked($ip)) {
        logAction($username, null, 'login', 'failed_ip_locked');
        return ['success' => false, 'message' => 'Your IP is temporarily locked. Try again later.'];
    }
    
    if (isUserLocked($username)) {
        logAction($username, null, 'login', 'failed_user_locked');
        return ['success' => false, 'message' => 'Your account is temporarily locked. Try again later.'];
    }
    
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        // User not allowed
        logAction($username, null, 'login', 'failed_not_allowed');
        return ['success' => false, 'message' => 'User not authorized to access this portal.'];
    }
    
    $settings = getSettings();
    $ldap_host = $settings['ldap_host'] ?? '';
    $ldap_domain = $settings['ldap_domain'] ?? '';
    
    if (empty($ldap_host) || empty($ldap_domain)) {
        return ['success' => false, 'message' => 'LDAP settings not configured.'];
    }
    
    $ldap_conn = @ldap_connect($ldap_host);
    if (!$ldap_conn) {
        return ['success' => false, 'message' => 'Could not connect to LDAP server.'];
    }
    
    ldap_set_option($ldap_conn, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($ldap_conn, LDAP_OPT_REFERRALS, 0);
    
    $ldap_user = $username . '@' . $ldap_domain;
    $bind = @ldap_bind($ldap_conn, $ldap_user, $password);
    
    if ($bind) {
        clearFailedLogins($username, $ip);
        logAction($username, null, 'login', 'success');
        $_SESSION['user'] = $username;
        $_SESSION['is_admin'] = isset($row['is_admin']) ? (bool)$row['is_admin'] : false;
        return ['success' => true];
    } else {
        recordFailedLogin($username, $ip);
        logAction($username, null, 'login', 'failed_bad_credentials');
        return ['success' => false, 'message' => 'Invalid username or password.'];
    }
}
