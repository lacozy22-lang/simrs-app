/**
 * SIMRS — Global JavaScript
 *
 * Responsibilities:
 *  1. Sidebar toggle (desktop collapse + mobile overlay)
 *  2. Password visibility toggle
 *  3. Auto-dismiss flash alerts
 *  4. CSRF token injection for fetch() calls
 *  5. Active confirmation for destructive actions
 */

document.addEventListener('DOMContentLoaded', function () {

    // ── 1. Sidebar Toggle ─────────────────────────────────────────────────────
    const sidebar      = document.getElementById('sidebar');
    const mainContent  = document.getElementById('mainContent');
    const toggleBtn    = document.getElementById('sidebarToggle');
    const MOBILE_BP    = 768;

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            if (window.innerWidth <= MOBILE_BP) {
                // Mobile: slide in/out as overlay
                sidebar.classList.toggle('mobile-open');
            } else {
                // Desktop: collapse sidebar, expand main content
                document.body.classList.toggle('sidebar-collapsed');
                localStorage.setItem(
                    'simrs_sidebar_collapsed',
                    document.body.classList.contains('sidebar-collapsed') ? '1' : '0'
                );
            }
        });

        // Restore desktop sidebar state from localStorage
        if (window.innerWidth > MOBILE_BP) {
            if (localStorage.getItem('simrs_sidebar_collapsed') === '1') {
                document.body.classList.add('sidebar-collapsed');
            }
        }

        // Close mobile sidebar when clicking outside of it
        document.addEventListener('click', function (e) {
            if (window.innerWidth <= MOBILE_BP
                && sidebar.classList.contains('mobile-open')
                && !sidebar.contains(e.target)
                && e.target !== toggleBtn
            ) {
                sidebar.classList.remove('mobile-open');
            }
        });
    }

    // ── 2. Password Visibility Toggle ─────────────────────────────────────────
    document.querySelectorAll('.toggle-password').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(this.dataset.target);
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            const icon = this.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye',      !isPassword);
                icon.classList.toggle('bi-eye-slash', isPassword);
            }
        });
    });

    // ── 3. Auto-dismiss Flash Alerts ──────────────────────────────────────────
    // Success alerts auto-dismiss after 5 seconds; errors stay until closed.
    document.querySelectorAll('.alert-success.alert-dismissible').forEach(function (el) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
            bsAlert.close();
        }, 5000);
    });

    // ── 4. CSRF Token for fetch() ─────────────────────────────────────────────
    // Makes it easy to use fetch() for AJAX without manually adding the token.
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    window.simrsFetch = function (url, options = {}) {
        return fetch(url, {
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                ...options.headers,
            },
            ...options,
        });
    };

    // ── 5. Queue Status Auto-Refresh ──────────────────────────────────────────
    // If we're on the queue monitor page, reload every 15 seconds.
    if (document.body.dataset.page === 'queue-monitor') {
        setInterval(function () {
            window.location.reload();
        }, 15000);
    }

    // ── 6. Select-all Checkbox (for bulk actions) ─────────────────────────────
    const selectAll = document.getElementById('selectAll');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.row-checkbox').forEach(function (cb) {
                cb.checked = selectAll.checked;
            });
        });
    }

    // ── 7. Tooltip initialization ─────────────────────────────────────────────
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el, { trigger: 'hover' });
    });

    // ── 8. Form double-submit prevention ─────────────────────────────────────
    document.querySelectorAll('form[data-loading]').forEach(function (form) {
        form.addEventListener('submit', function () {
            const btn = form.querySelector('[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Processing...';
            }
        });
    });

});