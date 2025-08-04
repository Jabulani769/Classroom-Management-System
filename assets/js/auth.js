// assets/js/auth.js
$(document).ready(function() {
    // Login form submission with animation
    $('#loginForm').submit(function(e) {
        e.preventDefault();
        
        const btn = $(this).find('button[type="submit"]');
        btn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Logging in...');
        btn.prop('disabled', true);
        
        // Simulate AJAX call (replace with actual AJAX)
        setTimeout(() => {
            // On success
            btn.html('Login Success! <i class="fas fa-check"></i>');
            setTimeout(() => {
                window.location.href = '../student/dashboard.php'; // Redirect based on role
            }, 1000);
            
            // On error would look like:
            // btn.html('Login Failed. Try Again');
            // btn.prop('disabled', false);
            // showErrorModal('Invalid credentials. Please try again.');
        }, 1500);
    });
});

function showErrorModal(message) {
    $('#errorModal .modal-body').html(message);
    $('#errorModal').modal('show');
    
    // Add animation
    $('#errorModal').on('shown.bs.modal', function() {
        $(this).find('.modal-content').addClass('animate__animated animate__headShake');
    });
    
    $('#errorModal').on('hidden.bs.modal', function() {
        $(this).find('.modal-content').removeClass('animate__animated animate__headShake');
    });
}