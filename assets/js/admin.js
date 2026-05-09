$(document).ready(function() {
    
    // Load Users
    function loadUsers() {
        $.post('api.php', { action: 'get_users' }, function(res) {
            if (res.success) {
                let html = '';
                res.users.forEach(u => {
                    const roleBadge = Number(u.is_admin) === 1 ? '<span class="badge bg-warning text-dark">Master Admin</span>' : '<span class="badge bg-secondary">Technician</span>';
                    const lockStatus = u.lock_expiry ? `<span class="text-danger">Locked until ${u.lock_expiry}</span>` : '<span class="text-success">Active</span>';
                    
                    let toggleBtn = Number(u.is_admin) === 1 
                        ? `<button class="btn btn-sm btn-outline-secondary me-2 btn-toggle" data-id="${u.id}" data-admin="0">Demote</button>` 
                        : `<button class="btn btn-sm btn-outline-warning me-2 btn-toggle" data-id="${u.id}" data-admin="1">Promote</button>`;
                    
                    html += `<tr>
                        <td class="fw-bold">${u.username}</td>
                        <td>${roleBadge}</td>
                        <td>${u.failed_attempts}</td>
                        <td>${lockStatus}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-info me-2 btn-manage-ous" data-id="${u.id}" data-admin="${u.is_admin}">Manage OUs</button>
                            ${toggleBtn}
                            <button class="btn btn-sm btn-danger btn-delete" data-id="${u.id}">Revoke Access</button>
                        </td>
                    </tr>`;
                });
                $('#usersTableBody').html(html);
            }
        }, 'json');
    }

    // Load Settings
    function loadSettings() {
        $.post('api.php', { action: 'get_settings' }, function(res) {
            if (res.success && res.settings) {
                for (const [key, val] of Object.entries(res.settings)) {
                    $(`input[name="${key}"]`).val(val);
                }
            }
        }, 'json');
    }

    // Initial Load
    loadUsers();
    loadSettings();

    // Load OUs
    function loadOus() {
        $.post('api.php', { action: 'get_ous' }, function(res) {
            if (res.success) {
                let html = '';
                res.ous.forEach(ou => {
                    html += `<tr>
                        <td>${ou.ou_path}</td>
                        <td>${ou.description || ''}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-danger btn-delete-ou" data-id="${ou.id}">Delete</button>
                        </td>
                    </tr>`;
                });
                if (html === '') html = '<tr><td colspan="3" class="text-center text-muted">No OUs added yet.</td></tr>';
                $('#ousTableBody').html(html);
            }
        }, 'json');
    }
    loadOus();

    // Add OU
    $('#addOuForm').on('submit', function(e) {
        e.preventDefault();
        const path = $('#newOuPath').val();
        const desc = $('#newOuDesc').val();
        $.post('api.php', { action: 'add_ou', ou_path: path, description: desc }, function(res) {
            const alert = $('#ouAlert');
            alert.removeClass('d-none alert-success alert-danger');
            if (res.success) {
                alert.addClass('alert-success').text('OU added successfully.').show();
                $('#newOuPath').val('');
                $('#newOuDesc').val('');
                loadOus();
            } else {
                alert.addClass('alert-danger').text(res.message).show();
            }
            setTimeout(() => alert.fadeOut(), 3000);
        }, 'json');
    });

    // Delete OU
    $(document).on('click', '.btn-delete-ou', function() {
        if (!confirm('Are you sure you want to delete this OU?')) return;
        const id = $(this).data('id');
        $.post('api.php', { action: 'delete_ou', id: id }, function(res) {
            if (res.success) { loadOus(); } 
            else { alert(res.message); }
        }, 'json');
    });

    // Manage User OUs
    $(document).on('click', '.btn-manage-ous', function() {
        const userId = $(this).data('id');
        const isAdmin = $(this).data('admin');
        
        if (Number(isAdmin) === 1) {
            alert('Master Admins automatically have access to all OUs.');
            return;
        }
        
        $('#assignOusUserId').val(userId);
        
        // Fetch all OUs and user's current OUs
        $.post('api.php', { action: 'get_ous' }, function(resOus) {
            if (resOus.success) {
                $.post('api.php', { action: 'get_user_ous', user_id: userId }, function(resUserOus) {
                    if (resUserOus.success) {
                        const userOuIds = resUserOus.ous.map(String);
                        let html = '';
                        resOus.ous.forEach(ou => {
                            const isChecked = userOuIds.includes(String(ou.id)) ? 'checked' : '';
                            html += `
                            <div class="form-check">
                              <input class="form-check-input ou-checkbox" type="checkbox" value="${ou.id}" id="ouCheck${ou.id}" ${isChecked}>
                              <label class="form-check-label" for="ouCheck${ou.id}">
                                ${ou.ou_path} <small class="text-muted">(${ou.description})</small>
                              </label>
                            </div>`;
                        });
                        if (html === '') html = '<p class="text-muted">No OUs configured in the system. Add OUs first.</p>';
                        $('#assignOusList').html(html);
                        const modal = new bootstrap.Modal(document.getElementById('assignOusModal'));
                        modal.show();
                    }
                }, 'json');
            }
        }, 'json');
    });

    // Save User OUs
    $('#assignOusForm').on('submit', function(e) {
        e.preventDefault();
        const userId = $('#assignOusUserId').val();
        const checkedOus = [];
        $('.ou-checkbox:checked').each(function() {
            checkedOus.push($(this).val());
        });
        
        $.post('api.php', { action: 'save_user_ous', user_id: userId, ou_ids: checkedOus }, function(res) {
            if (res.success) {
                const modal = bootstrap.Modal.getInstance(document.getElementById('assignOusModal'));
                modal.hide();
                alert('User OUs updated successfully.');
            } else {
                alert(res.message || 'Error updating OUs.');
            }
        }, 'json');
    });

    // Add User
    $('#addUserForm').on('submit', function(e) {
        e.preventDefault();
        const username = $('#newUsername').val();
        $.post('api.php', { action: 'add_user', username: username }, function(res) {
            const alert = $('#userAlert');
            alert.removeClass('d-none alert-success alert-danger');
            if (res.success) {
                alert.addClass('alert-success').text('User added successfully.').show();
                $('#newUsername').val('');
                loadUsers();
            } else {
                alert.addClass('alert-danger').text(res.message).show();
            }
            setTimeout(() => alert.fadeOut(), 3000);
        }, 'json');
    });

    // Delete User
    $(document).on('click', '.btn-delete', function() {
        if (!confirm('Are you sure you want to revoke this user\'s access to the portal?')) return;
        const id = $(this).data('id');
        $.post('api.php', { action: 'delete_user', id: id }, function(res) {
            if (res.success) { loadUsers(); } 
            else { alert(res.message); }
        }, 'json');
    });

    // Toggle Admin
    $(document).on('click', '.btn-toggle', function() {
        const id = $(this).data('id');
        const makeAdmin = $(this).data('admin');
        let msg = makeAdmin == 1 ? 'Promote this user to Master Admin?' : 'Demote this Admin to standard Technician?';
        if (!confirm(msg)) return;
        
        $.post('api.php', { action: 'toggle_admin', id: id, is_admin: makeAdmin }, function(res) {
            if (res.success) { loadUsers(); } 
            else { alert(res.message); }
        }, 'json');
    });

    // Save Settings
    $('#settingsForm').on('submit', function(e) {
        e.preventDefault();
        const formData = $(this).serializeArray();
        const settings = {};
        formData.forEach(item => settings[item.name] = item.value);
        
        $('#saveSettingsBtn').prop('disabled', true).text('Saving...');
        $.post('api.php', { action: 'save_settings', settings: settings }, function(res) {
            const alert = $('#settingsAlert');
            alert.removeClass('d-none alert-success alert-danger');
            if (res.success) {
                alert.addClass('alert-success').text('Settings saved successfully!');
            } else {
                alert.addClass('alert-danger').text(res.message || 'Error occurred.');
            }
            $('#saveSettingsBtn').prop('disabled', false).text('Save All Configurations');
        }, 'json');
    });
    
    // Test Email
    $('#testEmailBtn').on('click', function(e) {
        e.preventDefault();
        const alert = $('#emailTestAlert');
        alert.removeClass('d-none alert-success alert-danger').addClass('alert-info').text('Sending test email... please wait.').show();
        $(this).prop('disabled', true);
        
        $.post('api.php', { action: 'test_email' }, function(res) {
            alert.removeClass('alert-info');
            if (res.success) {
                alert.addClass('alert-success').text(res.message);
            } else {
                alert.addClass('alert-danger').text(res.message || 'Error occurred.');
            }
            $('#testEmailBtn').prop('disabled', false);
            setTimeout(() => alert.fadeOut(), 5000);
        }, 'json').fail(function() {
            alert.removeClass('alert-info').addClass('alert-danger').text('Network error testing email.');
            $('#testEmailBtn').prop('disabled', false);
        });
    });

});
