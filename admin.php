<?php
session_start();
if (!isset($_SESSION['user']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAPS PQ - Admin Configuration</title>
    <link rel="icon" href="assets/img/logo.png">
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <script src="assets/js/jquery.min.js"></script>
</head>
<body>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mt-4 mb-4">
        <div class="header-container">
            <img src="assets/img/logo.png" class="brand-logo" alt="Logo">
            <h4>LAPS Portal Configuration</h4>
        </div>
        <div class="nav-links">
            <a href="index.php">Back to Dashboard</a>
            <a href="audit.php">Audit Logs</a>
            <a href="#" id="logoutBtn">Logout</a>
        </div>
    </div>
    
    <div class="glass-card">
        <ul class="nav nav-tabs" id="adminTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button" role="tab">User Management</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="settings-tab" data-bs-toggle="tab" data-bs-target="#settings" type="button" role="tab">Application Settings</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="ous-tab" data-bs-toggle="tab" data-bs-target="#ous" type="button" role="tab">OU Management</button>
            </li>
        </ul>
        
        <div class="tab-content pt-4" id="adminTabsContent">
            <!-- User Management Tab -->
            <div class="tab-pane fade show active" id="users" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Authorized Users</h5>
                    <form id="addUserForm" class="d-flex w-50">
                        <input type="text" class="form-control me-2" id="newUsername" placeholder="New AD Username" required>
                        <button type="submit" class="btn btn-success text-nowrap">Add User</button>
                    </form>
                </div>
                <div id="userAlert" class="alert d-none"></div>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Tech Username</th>
                                <th>Role</th>
                                <th>Failed Locks</th>
                                <th>Lock Expiry</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <tr><td colspan="5" class="text-center text-muted">Loading users...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Settings Tab -->
            <div class="tab-pane fade" id="settings" role="tabpanel">
                <form id="settingsForm">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <h6>LDAP Connection</h6>
                            <div class="mb-3">
                                <label class="form-label text-muted small">LDAP Host</label>
                                <input type="text" class="form-control" name="ldap_host">
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted small">LDAP Domain</label>
                                <input type="text" class="form-control" name="ldap_domain">
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <h6>LAPS Service Account</h6>
                            <div class="mb-3">
                                <label class="form-label text-muted small">Service Username</label>
                                <input type="text" class="form-control" name="laps_svc_user">
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted small">Service Password</label>
                                <input type="password" class="form-control" name="laps_svc_pass">
                            </div>
                        </div>
                        <div class="col-md-12 mb-4">
                            <hr class="border-secondary">
                        </div>
                        <!-- Email settings -->
                        <div class="col-md-6 mb-4">
                            <h6 class="d-flex justify-content-between align-items-center">
                                SMTP Configuration
                                <button type="button" class="btn btn-sm btn-outline-info" id="testEmailBtn">Test Email Settings</button>
                            </h6>
                            <div id="emailTestAlert" class="alert d-none mt-2 mb-2 p-2 small"></div>
                            
                            <div class="mb-3">
                                <label class="form-label text-muted small">SMTP Host</label>
                                <input type="text" class="form-control" name="smtp_host">
                            </div>
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label class="form-label text-muted small">SMTP Port</label>
                                    <input type="number" class="form-control" name="smtp_port">
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label text-muted small">Security</label>
                                    <input type="text" class="form-control" name="smtp_secure" placeholder="tls or ssl">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted small">SMTP Username</label>
                                <input type="text" class="form-control" name="smtp_user">
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted small">SMTP Password</label>
                                <input type="password" class="form-control" name="smtp_pass">
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <h6>Alert Addresses</h6>
                            <div class="mb-3">
                                <label class="form-label text-muted small">From Address</label>
                                <input type="text" class="form-control" name="alert_email_from">
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted small">Send Alerts To</label>
                                <input type="text" class="form-control" name="alert_email_to">
                            </div>
                        </div>
                    </div>
                    
                    <div id="settingsAlert" class="alert d-none"></div>
                    <div class="d-grid mt-2">
                        <button type="submit" class="btn btn-brand btn-lg" id="saveSettingsBtn">Save All Configurations</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- OU Management Tab -->
        <div class="tab-pane fade pt-4" id="ous" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Managed OUs</h5>
                <form id="addOuForm" class="d-flex w-50">
                    <input type="text" class="form-control me-2" id="newOuPath" placeholder="OU=Workstations,DC=domain,DC=local" required>
                    <input type="text" class="form-control me-2" id="newOuDesc" placeholder="Description (Optional)">
                    <button type="submit" class="btn btn-success text-nowrap">Add OU</button>
                </form>
            </div>
            <div id="ouAlert" class="alert d-none"></div>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle">
                    <thead>
                        <tr>
                            <th>OU Path</th>
                            <th>Description</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="ousTableBody">
                        <tr><td colspan="3" class="text-center text-muted">Loading OUs...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    </div>
</div>

</div>

<!-- Assign OUs Modal -->
<div class="modal fade" id="assignOusModal" tabindex="-1" aria-labelledby="assignOusModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content bg-dark text-light border-secondary">
      <div class="modal-header border-secondary">
        <h5 class="modal-title" id="assignOusModalLabel">Manage Assigned OUs</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="assignOusForm">
            <input type="hidden" id="assignOusUserId">
            <div id="assignOusList" class="mb-3">
                <!-- Checkboxes populated via JS -->
            </div>
        </form>
      </div>
      <div class="modal-footer border-secondary">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" form="assignOusForm" class="btn btn-brand">Save Assignments</button>
      </div>
    </div>
  </div>
</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/admin.js"></script>
<script>
    $('#logoutBtn').on('click', function(e) {
        e.preventDefault();
        $.post('api.php', { action: 'logout' }, function() { window.location.href = 'index.php'; });
    });
</script>
</body>
</html>
