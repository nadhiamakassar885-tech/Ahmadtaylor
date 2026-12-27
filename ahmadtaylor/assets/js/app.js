/**
 * Ahmad Taylor - Small interactions
 */
document.addEventListener('DOMContentLoaded', function () {
    // Mobile nav toggle
    var toggle = document.getElementById('navToggle');
    var nav = document.getElementById('mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var isOpen = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        // Close when clicking outside
        document.addEventListener('click', function (e) {
            if (!nav.classList.contains('open')) return;
            if (toggle.contains(e.target) || nav.contains(e.target)) return;
            nav.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
        });
    }

    // Auto-hide alerts after a while (only flash)
    var flashAlerts = document.querySelectorAll('.flash-wrap .alert');
    flashAlerts.forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity 0.4s ease';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 400);
        }, 4500);
    });

    // Confirm delete actions
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            var msg = el.getAttribute('data-confirm') || 'Yakin ingin menghapus data ini?';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // Auto-format phone-ish input (light touch)
    var phoneInputs = document.querySelectorAll('input[name="customer_phone"]');
    phoneInputs.forEach(function (input) {
        input.addEventListener('input', function () {
            // allow +, digits, spaces, dashes
            this.value = this.value.replace(/[^0-9+\-\s]/g, '');
        });
    });
});
