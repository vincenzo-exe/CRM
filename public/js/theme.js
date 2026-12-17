(() => {
    const key = 'mini-crm-theme';
    const root = document.documentElement;
    const controls = document.querySelectorAll('[data-theme-toggle]');
    const themeColor = document.querySelector('meta[name="theme-color"]');

    const applyTheme = (theme) => {
        const isDark = theme === 'dark';
        root.dataset.theme = isDark ? 'dark' : 'light';
        controls.forEach((control) => {
            control.setAttribute('aria-pressed', String(isDark));
            control.setAttribute('aria-label', isDark ? 'Activer le thème clair' : 'Activer le thème sombre');
            const label = control.querySelector('[data-theme-label]');
            if (label) {
                label.textContent = isDark ? 'Activer le thème clair' : 'Activer le thème sombre';
            }
        });
        if (themeColor) {
            themeColor.setAttribute('content', isDark ? '#101114' : '#f5f5f7');
        }
    };

    applyTheme(root.dataset.theme || 'light');

    controls.forEach((control) => {
        control.addEventListener('click', () => {
            const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
            applyTheme(next);
            try {
                localStorage.setItem(key, next);
            } catch (error) {
                // The selected theme remains active for this page.
            }
        });
    });
})();
