(function () {
    const themeButtonSelector = '[data-theme-toggle]';
    const root = document.documentElement;
    const storedTheme = localStorage.getItem('elib-theme');

    if (storedTheme === 'light' || storedTheme === 'dark') {
        root.dataset.theme = storedTheme;
    }

    function updateThemeButton(button, theme) {
        const isDark = theme === 'dark';
        const icon = button.querySelector('i');
        const label = button.querySelector('[data-theme-label]');

        button.setAttribute('aria-pressed', String(isDark));
        button.setAttribute('aria-label', isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap');
        button.setAttribute('title', isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap');

        if (icon) {
            icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
        }

        if (label) {
            label.textContent = isDark ? 'Terang' : 'Gelap';
        }
    }

    function setTheme(theme) {
        root.dataset.theme = theme;
        localStorage.setItem('elib-theme', theme);

        document.querySelectorAll(themeButtonSelector).forEach(function (button) {
            updateThemeButton(button, theme);
        });
    }

    document.querySelectorAll(themeButtonSelector).forEach(function (button) {
        updateThemeButton(button, root.dataset.theme || 'light');
        button.addEventListener('click', function () {
            setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
        });
    });

    if (window.jQuery && jQuery.fn.dataTable) {
        jQuery.extend(true, jQuery.fn.dataTable.defaults, {
            language: {
                search: 'Cari:',
                searchPlaceholder: 'Ketik untuk mencari...',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                infoEmpty: 'Belum ada data',
                infoFiltered: '(disaring dari _MAX_ data)',
                zeroRecords: 'Data tidak ditemukan',
                emptyTable: 'Belum ada data untuk ditampilkan',
                paginate: {
                    previous: 'Sebelumnya',
                    next: 'Berikutnya',
                },
            },
        });

        jQuery(function ($) {
            $('table[data-enhanced-table]').each(function () {
                if (!$.fn.DataTable.isDataTable(this)) {
                    $(this).DataTable({
                        responsive: true,
                        autoWidth: false,
                        pageLength: 10,
                    });
                }
            });
        });
    }
})();
