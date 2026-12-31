/**
 * Global Application JavaScript
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Initialize Bootstrap Tooltips & Popovers
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // 2. Auto-hide alerts after 6 seconds
    const autoAlerts = document.querySelectorAll('.alert-auto-dismiss');
    autoAlerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 6000);
    });

    // 3. Password Strength Indicator on Register Page
    const passwordInput = document.getElementById('reg_password');
    const strengthMeter = document.getElementById('password-strength-bar');
    const strengthText = document.getElementById('password-strength-text');

    if (passwordInput && strengthMeter) {
        passwordInput.addEventListener('input', function () {
            const val = passwordInput.value;
            let score = 0;
            if (val.length >= 8) score += 25;
            if (/[A-Z]/.test(val)) score += 25;
            if (/[0-9]/.test(val)) score += 25;
            if (/[^A-Za-z0-9]/.test(val)) score += 25;

            strengthMeter.style.width = score + '%';
            if (score <= 25) {
                strengthMeter.className = 'progress-bar bg-danger';
                if (strengthText) strengthText.textContent = 'Weak';
            } else if (score <= 50) {
                strengthMeter.className = 'progress-bar bg-warning';
                if (strengthText) strengthText.textContent = 'Fair';
            } else if (score <= 75) {
                strengthMeter.className = 'progress-bar bg-info';
                if (strengthText) strengthText.textContent = 'Good';
            } else {
                strengthMeter.className = 'progress-bar bg-success';
                if (strengthText) strengthText.textContent = 'Strong';
            }
        });
    }

    // 4. Confirm Password Match Validation
    const confirmInput = document.getElementById('reg_confirm_password');
    if (passwordInput && confirmInput) {
        confirmInput.addEventListener('input', function () {
            if (confirmInput.value !== passwordInput.value) {
                confirmInput.setCustomValidity('Passwords do not match');
            } else {
                confirmInput.setCustomValidity('');
            }
        });
    }

    // 5. Polling unread notification badge (every 30 seconds)
    const notifBadge = document.getElementById('navbar-notif-badge');
    if (notifBadge && window.BASE_URL) {
        setInterval(function () {
            fetch(window.BASE_URL + '/api/notifications.php?action=count')
                .then(r => r.json())
                .then(data => {
                    if (data && typeof data.count !== 'undefined') {
                        if (data.count > 0) {
                            notifBadge.textContent = data.count;
                            notifBadge.classList.remove('d-none');
                        } else {
                            notifBadge.classList.add('d-none');
                        }
                    }
                })
                .catch(() => {});
        }, 30000);
    }
});
