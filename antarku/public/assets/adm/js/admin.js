/* Interaksi panel admin: sidebar mobile, toggle password, modal konfirmasi, modal form, toast */
(function () {
    // 1. Toggle Sidebar Mobile
    var sidebar = document.getElementById('admSidebar');
    var backdrop = document.getElementById('admBackdrop');
    var openBtn = document.getElementById('admMenuBtn');
    var closeBtn = document.getElementById('admCloseBtn');

    function setSidebar(open) {
        if (!sidebar || !backdrop) { return; }
        sidebar.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
    }
    if (openBtn) { openBtn.addEventListener('click', function () { setSidebar(true); }); }
    if (closeBtn) { closeBtn.addEventListener('click', function () { setSidebar(false); }); }
    if (backdrop) { backdrop.addEventListener('click', function () { setSidebar(false); }); }

    // 2. Show/Hide Password di Login Admin
    document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-pass'));
            if (!input) { return; }
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    // 3. Toast auto-dismiss & close
    document.querySelectorAll('.adm-toast').forEach(function (toast) {
        var close = toast.querySelector('[data-toast-close]');
        if (close) {
            close.addEventListener('click', function () { toast.remove(); });
        }
        setTimeout(function () {
            if (toast.parentNode) { toast.remove(); }
        }, 5000);
    });

    // 4. Modal Konfirmasi Global untuk Form dengan data-confirm="..."
    var confirmModal = document.getElementById('admConfirmModal');
    var confirmTitle = document.getElementById('admConfirmTitle');
    var confirmText = document.getElementById('admConfirmText');
    var confirmOk = document.getElementById('admConfirmOk');
    var pendingForm = null;

    function closeConfirm() {
        if (!confirmModal) { return; }
        confirmModal.classList.remove('is-open');
        pendingForm = null;
    }

    if (confirmModal) {
        confirmModal.querySelectorAll('[data-modal-close]').forEach(function (el) {
            el.addEventListener('click', closeConfirm);
        });
        confirmModal.addEventListener('click', function (e) {
            if (e.target === confirmModal) { closeConfirm(); }
        });
        if (confirmOk) {
            confirmOk.addEventListener('click', function () {
                if (pendingForm) {
                    var f = pendingForm;
                    pendingForm = null;
                    confirmModal.classList.remove('is-open');
                    f.dataset.confirmed = '1';
                    f.submit();
                }
            });
        }
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.dataset || !form.dataset.confirm || form.dataset.confirmed === '1') { return; }
        if (!confirmModal) { return; }
        e.preventDefault();
        pendingForm = form;
        confirmTitle.textContent = form.dataset.confirmTitle || 'Konfirmasi Tindakan';
        confirmText.textContent = form.dataset.confirm;
        confirmOk.textContent = form.dataset.confirmLabel || 'Ya, Lanjutkan';
        confirmOk.className = 'adm-btn ' + (form.dataset.confirmVariant === 'danger' ? 'adm-btn-danger' : 'adm-btn-primary');
        confirmModal.classList.add('is-open');
    });

    // 5. Modal Generic (data-open-modal / data-close-modal)
    document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-open-modal');
            var modal = document.getElementById(id);
            if (modal) { modal.classList.add('is-open'); }
        });
    });
    document.querySelectorAll('.adm-modal-backdrop').forEach(function (modal) {
        modal.querySelectorAll('[data-modal-close]').forEach(function (el) {
            el.addEventListener('click', function () { modal.classList.remove('is-open'); });
        });
        modal.addEventListener('click', function (e) {
            if (e.target === modal) { modal.classList.remove('is-open'); }
        });
    });

    // 6. Modal Edit Layanan (isi nilai dari data-*)
    var editModal = document.getElementById('modalEditLayanan');
    if (editModal) {
        var editForm = document.getElementById('formEditLayanan');
        document.querySelectorAll('[data-edit-layanan]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                editForm.action = btn.dataset.action;
                document.getElementById('editNama').value = btn.dataset.nama || '';
                document.getElementById('editKapasitas').value = btn.dataset.kapasitas || '';
                document.getElementById('editTarifDasar').value = btn.dataset.tarifDasar || '';
                document.getElementById('editTarifMin').value = btn.dataset.tarifMin || '';
                document.getElementById('editTarifMaks').value = btn.dataset.tarifMaks || '';
                editModal.classList.add('is-open');
            });
        });
    }

    // 7. Modal Detail Transaksi (Pembayaran / Mutasi Saldo)
    var txModal = document.getElementById('modalDetailTx');
    if (txModal) {
        var txBody = document.getElementById('detailTxBody');
        var txTitle = document.getElementById('detailTxTitle');
        document.querySelectorAll('[data-detail-tx]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var items = [];
                try { items = JSON.parse(btn.dataset.detailTx || '[]'); } catch (_) {}
                txTitle.textContent = btn.dataset.detailTitle || 'Detail Transaksi';
                txBody.innerHTML = '';
                var grid = document.createElement('div');
                grid.className = 'adm-kv-grid';
                items.forEach(function (it) {
                    var box = document.createElement('div');
                    box.className = 'adm-kv';
                    var s = document.createElement('small');
                    s.textContent = it[0];
                    var v = document.createElement('strong');
                    v.textContent = it[1];
                    box.appendChild(s);
                    box.appendChild(v);
                    grid.appendChild(box);
                });
                txBody.appendChild(grid);
                txModal.classList.add('is-open');
            });
        });
    }

    // 8. Dropdown Menu Profil Header Admin
    var profileMenu = document.getElementById('admProfileMenu');
    var profileBtn = document.getElementById('admProfileBtn');
    if (profileMenu && profileBtn) {
        var setProfileMenu = function (open) {
            profileMenu.classList.toggle('is-open', open);
            profileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        profileBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            setProfileMenu(!profileMenu.classList.contains('is-open'));
        });
        document.addEventListener('click', function (e) {
            if (!profileMenu.contains(e.target)) { setProfileMenu(false); }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { setProfileMenu(false); }
        });
    }
})();
