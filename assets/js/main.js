// Theme toggle
(function () {
    const root = document.documentElement;
    const btn = document.getElementById('themeToggleBtn');
    const stored = localStorage.getItem('sb-theme');

    if (stored === 'dark') {
        root.setAttribute('data-theme', 'dark');
    }

    if (btn) {
        btn.addEventListener('click', () => {
            const current = root.getAttribute('data-theme') || 'light';
            const next = current === 'light' ? 'dark' : 'light';
            root.setAttribute('data-theme', next);
            localStorage.setItem('sb-theme', next);
        });
    }
})();

// Simple global loader helpers
window.SBLoader = {
    show() {
        const el = document.getElementById('loader');
        if (el) el.classList.remove('d-none');
    },
    hide() {
        const el = document.getElementById('loader');
        if (el) el.classList.add('d-none');
    }
};

