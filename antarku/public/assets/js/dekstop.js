(function () {
    const sidebar = document.getElementById('app-sidebar');
    const open = document.querySelector('.desktop-menu');
    const close = document.querySelector('.desktop-close');

    if (!sidebar || !open || !close) return;

    const desktop = window.matchMedia('(min-width: 1024px)');
    let collapsed = false;

    try {
        collapsed =
            localStorage.getItem('antarku.sidebarCollapsed') === '1';
    } catch (_) { }

    function apply(focusOpen = false) {
        const hidden = desktop.matches && collapsed;

        document.body.classList.toggle(
            'is-sidebar-collapsed',
            hidden
        );

        sidebar.inert = hidden;
        open.setAttribute('aria-expanded', String(!hidden));

        if (focusOpen && hidden) {
            open.focus();
        }

        requestAnimationFrame(function () {
            if (window.AK && window.AK.map) {
                window.AK.map.invalidateSize({ pan: false });
            }
        });
    }

    function change(value) {
        collapsed = value;

        try {
            localStorage.setItem(
                'antarku.sidebarCollapsed',
                value ? '1' : '0'
            );
        } catch (_) { }

        apply(value);

        if (!value) {
            close.focus();
        }
    }

    open.addEventListener('click', function () {
        change(false);
    });

    close.addEventListener('click', function () {
        change(true);
    });

    desktop.addEventListener('change', function () {
        apply();
    });

    document.querySelectorAll(
        '.app-sidebar .bottom-nav a.on'
    ).forEach(function (a) {
        a.setAttribute('aria-current', 'page');
    });

    apply();
})();