<?php
// includes/laps.php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/logger.php';

function getComputerDN($target_pc, $ldap_host, $ldap_domain, $svc_user, $svc_pass) {
    $ldap_conn = @ldap_connect($ldap_host);
    if (!$ldap_conn) return false;
    
    ldap_set_option($ldap_conn, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($ldap_conn, LDAP_OPT_REFERRALS, 0);
    
    $ldap_user = $svc_user . '@' . $ldap_domain;
    if (!@ldap_bind($ldap_conn, $ldap_user, $svc_pass)) return false;
    
    $domain_parts = explode('.', $ldap_domain);
    $base_dn = "DC=" . implode(",DC=", $domain_parts);
    
    $filter = "(&(objectClass=computer)(sAMAccountName=" . $target_pc . "$))";
    $search = @ldap_search($ldap_conn, $base_dn, $filter, array("distinguishedName"));
    
    if (!$search) return false;
    
    $entries = @ldap_get_entries($ldap_conn, $search);
    if ($entries["count"] > 0) {
        return $entries[0]["distinguishedname"][0];
    }
    
    return false;
}

function checkOuAccess($username, $computer_dn) {
    if (empty($computer_dn)) return false;
    
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT id, is_admin FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) return false;
    if ($user['is_admin']) return true; // Master admins bypass restrictions
    
    $stmt = $pdo->prepare("
        SELECT o.ou_path 
        FROM ous o
        JOIN user_ous uo ON o.id = uo.ou_id
        WHERE uo.user_id = ?
    ");
    $stmt->execute([$user['id']]);
    $allowed_ous = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($allowed_ous)) return false;
    
    $computer_dn_lower = strtolower($computer_dn);
    foreach ($allowed_ous as $ou) {
        $ou_lower = strtolower($ou);
        if (substr($computer_dn_lower, -strlen($ou_lower)) === $ou_lower) {
            return true;
        }
    }
    
    return false;
}

function getLapsPassword($username, $target_pc) {
    if (!preg_match('/^[a-zA-Z0-9_-]+$/', $target_pc)) {
        logAction($username, $target_pc, 'query', 'failed_invalid_input');
        return ['success' => false, 'message' => 'Invalid PC name format.'];
    }
    
    $settings = getSettings();
    $svc_user = $settings['laps_svc_user'] ?? '';
    $svc_pass = $settings['laps_svc_pass'] ?? '';
    $domain = $settings['ldap_domain'] ?? '';
    $ldap_host = $settings['ldap_host'] ?? '';
    
    if (empty($svc_user) || empty($svc_pass)) {
        return ['success' => false, 'message' => 'Service account not configured.'];
    }
    
    // Lookup PC in LDAP and verify OU access
    $computer_dn = getComputerDN($target_pc, $ldap_host, $domain, $svc_user, $svc_pass);
    if (!$computer_dn) {
        logAction($username, $target_pc, 'query', 'failed_not_found_ldap');
        return ['success' => false, 'message' => 'Computer not found in AD.'];
    }
    
    if (!checkOuAccess($username, $computer_dn)) {
        logAction($username, $target_pc, 'query', 'failed_access_denied_ou');
        return ['success' => false, 'message' => 'Access Denied: You do not have permission to view LAPS passwords for this Organizational Unit.'];
    }
    
    // We construct a PowerShell script to fetch the password.
    // It creates a credential object and uses Get-LapsADPassword (or Get-AdmPwdPassword)
    $ps_script = <<<PS
\$ErrorActionPreference = "Stop"
\$username = '$svc_user@$domain'
\$password = '$svc_pass'
\$target = '$target_pc'

\$secstr = New-Object -TypeName System.Security.SecureString
\$password.ToCharArray() | ForEach-Object {\$secstr.AppendChar(\$_)}
\$cred = New-Object -TypeName System.Management.Automation.PSCredential (\$username, \$secstr)

\$errors = @()

try {
    Import-Module LAPS -ErrorAction SilentlyContinue
    
    # Try New Windows LAPS
    \$result = Get-LapsADPassword -Identity \$target -Credential \$cred -DecryptionCredential \$cred -AsPlainText
    
    if (\$null -ne \$result) {
        if (\$result.Password) {
            Write-Output \$result.Password
            exit 0
        } elseif (\$result.DecryptionStatus -ieq 'Unauthorized') {
            Write-Output "ERROR: LAPS Password is encrypted in AD. Your target PC password was found, but the Web Server's Windows account does not have permission to decrypt it! (Authorized Decryptor: \$(\$result.AuthorizedDecryptor))"
            exit 0
        } else {
            # Object returned, but no Password property. Let's dump the object for debugging.
            Write-Output "DEBUG (No Password property): \$(\$result | Out-String)"
            exit 0
        }
    } else {
        # Nothing was returned without an error throwing!
        \$errors += "LAPS Command executed but returned absolutely nothing."
    }
} catch {
    \$errors += "LAPS Module/Command Error: \$_"
}

# Output the error so UI catches it
if (\$errors.Count -gt 0) {
    Write-Output "NOT_FOUND - Debug Info: \$(\$errors -join ' | ')"
} else {
    Write-Output "NOT_FOUND"
}
exit 0
PS;
    
    $tmp_file = sys_get_temp_dir() . '/laps_query_' . uniqid() . '.ps1';
    file_put_contents($tmp_file, $ps_script);
    
    // Check if sysnative exists (meaning PHP is 32-bit running on 64-bit OS), force 64-bit powershell
    $windir = getenv('WINDIR') ?: 'C:\Windows';
    $sysnative = $windir . '\\sysnative\\WindowsPowerShell\\v1.0\\powershell.exe';
    $ps_exe = file_exists($sysnative) ? $sysnative : 'powershell.exe';
    
    // Capture stderr using 2>&1
    $command = escapeshellarg($ps_exe) . ' -NoProfile -NonInteractive -ExecutionPolicy Bypass -File "' . $tmp_file . '" 2>&1';
    $output = shell_exec($command);
    
    // Uncomment for debugging if issues persist
    // error_log("LAPS PowerShell Output: " . print_r($output, true));
    
    unlink($tmp_file);
    
    $output = trim($output);
    
    if (strpos($output, "NOT_FOUND") !== false || empty($output)) {
        logAction($username, $target_pc, 'query', 'failed_not_found');
        return ['success' => false, 'message' => 'Password not found or access denied. ' . (empty($output) ? 'No output from script.' : $output)];
    } else {
        logAction($username, $target_pc, 'query', 'success');
        return ['success' => true, 'password' => $output];
    }
}
