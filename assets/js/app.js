/* Event Management System - shared front-end behaviour */
document.addEventListener('DOMContentLoaded', function () {
    var body = document.body;

    // Mobile sidebar
    var toggle = document.getElementById('sidebarToggle');
    var backdrop = document.getElementById('sidebarBackdrop');
    if (toggle) toggle.addEventListener('click', function () { body.classList.toggle('sidebar-open'); });
    if (backdrop) backdrop.addEventListener('click', function () { body.classList.remove('sidebar-open'); });

    // Flash messages (SweetAlert2 toasts)
    if (window.Swal && Array.isArray(window.FLASH)) {
        var icons = { success: 'success', error: 'error', warning: 'warning', info: 'info' };
        window.FLASH.forEach(function (f, i) {
            setTimeout(function () {
                Swal.fire({
                    toast: true, position: 'top-end', icon: icons[f.type] || 'info', title: f.msg,
                    showConfirmButton: false, timer: 4500, timerProgressBar: true
                });
            }, i * 400);
        });
    }

    // Confirmation dialogs for forms: <form class="js-confirm" data-title="" data-text="" data-confirm="">
    document.querySelectorAll('form.js-confirm').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            Swal.fire({
                title: form.dataset.title || 'Are you sure?',
                text: form.dataset.text || '',
                icon: form.dataset.icon || 'warning',
                showCancelButton: true,
                confirmButtonColor: form.dataset.color || '#7c3aed',
                cancelButtonColor: '#6b7280',
                confirmButtonText: form.dataset.confirm || 'Yes, continue'
            }).then(function (r) { if (r.isConfirmed) form.submit(); });
        });
    });

    // Client side table search + filters
    function applyTable(table) {
        var id = '#' + table.id;
        var searchEl = document.querySelector('[data-table-search="' + id + '"]');
        var term = searchEl ? searchEl.value.trim().toLowerCase() : '';
        var filters = Array.prototype.slice.call(document.querySelectorAll('[data-table-filter="' + id + '"]'));
        var visible = 0;
        table.querySelectorAll('tbody tr:not(.no-results)').forEach(function (row) {
            var ok = !term || row.textContent.toLowerCase().indexOf(term) !== -1;
            filters.forEach(function (f) {
                if (!ok || !f.value) return;
                var cell = row.children[parseInt(f.dataset.col, 10)];
                if (!cell || cell.textContent.trim().toLowerCase().indexOf(f.value.toLowerCase()) === -1) ok = false;
            });
            row.style.display = ok ? '' : 'none';
            if (ok) visible++;
        });
        var empty = table.querySelector('tbody tr.no-results');
        if (empty) empty.style.display = visible ? 'none' : '';
    }
    document.querySelectorAll('table[id]').forEach(function (table) {
        var id = '#' + table.id;
        document.querySelectorAll('[data-table-search="' + id + '"], [data-table-filter="' + id + '"]').forEach(function (el) {
            el.addEventListener('input', function () { applyTable(table); });
            el.addEventListener('change', function () { applyTable(table); });
        });
    });

    // Password visibility
    document.querySelectorAll('.toggle-pass').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.querySelector(btn.dataset.target);
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
        });
    });

    // Image preview
    document.querySelectorAll('input[data-preview]').forEach(function (inp) {
        inp.addEventListener('change', function () {
            var img = document.querySelector(inp.dataset.preview);
            if (!img || !inp.files || !inp.files[0]) return;
            img.src = URL.createObjectURL(inp.files[0]);
            img.classList.remove('d-none');
        });
    });

    // Demo login quick-fill
    document.querySelectorAll('[data-demo-email]').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('email').value = b.dataset.demoEmail;
            document.getElementById('password').value = b.dataset.demoPass;
        });
    });

    // Disable double submits
    document.querySelectorAll('form[data-once]').forEach(function (f) {
        f.addEventListener('submit', function () {
            var b = f.querySelector('button[type=submit]');
            if (b) setTimeout(function () { b.disabled = true; }, 10);
        });
    });
});
