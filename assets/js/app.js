$(document).ready(function() {

    $('#loginForm').on('submit', function(e) {
        e.preventDefault();
        $('#loginAlert').addClass('d-none');
        $('#loginBtn').prop('disabled', true).text('Authenticating...');
        
        $.post('api.php', {
            action: 'login',
            username: $('input[name="username"]').val(),
            password: $('input[name="password"]').val()
        }, function(res) {
            if (res.success) {
                window.location.reload();
            } else {
                $('#loginAlert').removeClass('d-none').text(res.message);
                $('#loginBtn').prop('disabled', false).text('Authenticate');
            }
        }, 'json').fail(function() {
            $('#loginAlert').removeClass('d-none').text('Network error occurred.');
            $('#loginBtn').prop('disabled', false).text('Authenticate');
        });
    });

    $('#queryForm').on('submit', function(e) {
        e.preventDefault();
        $('#queryAlert').addClass('d-none');
        $('#resultContainer').addClass('d-none');
        $('#queryBtn').prop('disabled', true).text('Querying...');
        
        const target = $('input[name="target_pc"]').val();
        
        $.post('api.php', {
            action: 'query',
            target_pc: target
        }, function(res) {
            if (res.success) {
                $('#resTarget').text(target);
                $('#passwordResult').text(res.password);
                $('#resultContainer').removeClass('d-none');
            } else {
                $('#queryAlert').removeClass('d-none').text(res.message);
            }
            $('#queryBtn').prop('disabled', false).text('Retrieve Password');
            $('input[name="target_pc"]').val(''); // clear input
        }, 'json').fail(function() {
            $('#queryAlert').removeClass('d-none').text('Network error. Check logs.');
            $('#queryBtn').prop('disabled', false).text('Retrieve Password');
        });
    });

    $('#logoutBtn').on('click', function(e) {
        e.preventDefault();
        $.post('api.php', { action: 'logout' }, function() {
            window.location.reload();
        });
    });

});
