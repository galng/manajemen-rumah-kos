/* KosKu — interaksi umum: CSRF, AJAX, modal, toast, switcher, notifikasi */
(function () {
    'use strict';

    // --------------------------------------------------
    // CSRF untuk semua request jQuery (mode cookie: baca cookie terkini)
    // --------------------------------------------------
    function readCsrfCookie() {
        const m = document.cookie.match(/(?:^|;\s*)csrf_cookie_name=([^;]+)/);
        return m ? decodeURIComponent(m[1]) : null;
    }

    function currentCsrf() {
        return readCsrfCookie()
            || document.querySelector('meta[name="csrf-token"]')?.content
            || '';
    }

    $.ajaxSetup({
        beforeSend: function (xhr) {
            xhr.setRequestHeader('X-CSRF-TOKEN', currentCsrf());
        },
    });

    // --------------------------------------------------
    // DataTables server-side (pola standar semua modul)
    // --------------------------------------------------
    window.initDataTable = function (selector, opts) {
        opts = opts || {};
        const $el = $(selector);
        const url = $el.data('url');

        const columns = (opts.columns || []).map(function (c) {
            return { data: c.data, name: c.data, orderable: c.orderable !== false, searchable: c.searchable === true, defaultContent: c.defaultContent || '' };
        });

        const table = $el.DataTable({
            processing: true,
            serverSide: true,
            searching: opts.searching !== false,
            lengthChange: true,
            pageLength: 10,
            order: opts.order || [[0, 'desc']],
            ajax: {
                url: url,
                data: function (d) {
                    // Sertakan filter kustom dari elemen pendamping
                    $.each(opts.filters || {}, function (key, sel) {
                        const v = $(sel).val();
                        if (v) d[key] = v;
                    });
                },
            },
            columns: columns,
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_',
                info: '_START_–_END_ dari _TOTAL_ data',
                infoEmpty: 'Belum ada data',
                infoFiltered: '(disaring dari _MAX_)',
                zeroRecords: 'Tidak ada data yang cocok',
                paginate: { first: 'Awal', last: 'Akhir', next: '›', previous: '‹' },
            },
            dom: '<"flex flex-wrap items-center gap-3 mb-4"lfr>t<"flex flex-wrap items-center justify-between gap-3 mt-4"ip>',
        });

        // Muat ulang saat filter berubah
        $.each(opts.filters || {}, function (key, sel) {
            $(document).on('change', sel, function () {
                table.ajax.reload();
            });
        });

        return table;
    };

    // --------------------------------------------------
    // Toast — SweetAlert2 + Alpine (untuk layout baru)
    // --------------------------------------------------
    window.toast = function (icon, title, text) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: icon,
            title: title,
            text: text || '',
            showConfirmButton: false,
            timer: 3200,
            timerProgressBar: true,
            customClass: { container: 'z-[100]' }
        });
    };

    // Toast Alpine (untuk layout yang menggunakan x-data toast)
    window.toastAlpine = function (icon, title, text) {
        const container = document.querySelector('[x-data="{ toastVisible: false }"]');
        if (!container) return;
        const alpine = container.__x;
        if (!alpine) return;

        const bg = icon === 'success' ? 'bg-emerald-500' : icon === 'error' ? 'bg-red-500' : 'bg-indigo-500';
        const iconName = icon === 'success' ? 'check-circle' : icon === 'error' ? 'alert-circle' : 'info';
        const el = document.createElement('div');
        el.className = `pointer-events-auto ${bg} text-white px-4 py-3 rounded-xl shadow-lg min-w-[300px] flex items-start gap-3 animate-in fade-in slide-in-from-top-4 duration-200`;
        el.innerHTML = `
            <i data-lucide="${iconName}" class="h-5 w-5 shrink-0 mt-0.5"></i>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-bold leading-tight">${title}</p>
                ${text ? `<p class="text-xs text-emerald-50/80 mt-0.5 leading-tight">${text}</p>` : ''}
            </div>
        `;
        container.appendChild(el);
        lucide.createIcons(el);
        alpine.toastVisible = true;
        setTimeout(() => {
            el.remove();
            if (container.children.length === 0) alpine.toastVisible = false;
        }, 3200);
    };

    window.confirmSwal = function (opts) {
        return Swal.fire({
            title: opts.title || 'Yakin?',
            text: opts.text || '',
            icon: opts.icon || 'warning',
            showCancelButton: true,
            confirmButtonText: opts.confirm || 'Ya, lanjutkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: opts.danger ? '#dc2626' : '#4f46e5',
        });
    };

    // --------------------------------------------------
    // Modal form AJAX: muat form → tampilkan → kirim → refresh
    // --------------------------------------------------
    window.openModalForm = function (opts) {
        const modal = $('#app-modal');
        modal.find('.modal-title').text(opts.title || 'Formulir');
        modal.find('.modal-body').html('<div class="flex justify-center py-10 text-slate-400">Memuat…</div>');
        modal.removeClass('hidden');

        const load = () => {
            if (!opts.url) {
                modal.find('.modal-body').html(opts.html || '');
                if (opts.onLoaded) opts.onLoaded(modal);
                return;
            }
            $.get(opts.url, function (html) {
                modal.find('.modal-body').html(html);
                if (opts.onLoaded) opts.onLoaded(modal);
            }).fail(function (xhr) {
                modal.find('.modal-body').html(
                    '<div class="rounded-lg bg-red-50 p-4 text-sm text-red-700">' +
                    (xhr.responseJSON?.message || 'Gagal memuat formulir.') + '</div>'
                );
            });
        };

        if (opts.confirmFirst) {
            confirmSwal(opts.confirmFirst).then((r) => {
                if (r.isConfirmed) load();
                else modal.addClass('hidden');
            });
        } else {
            load();
        }
    };

    window.closeModal = function () {
        $('#app-modal').addClass('hidden');
    };

    // Submit form di dalam modal (AJAX) — pola seragam seluruh modul.
    $(document).on('submit', '.ajax-form', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn  = $form.find('[type="submit"]');
        const url   = $form.attr('action');

        // Sertakan CSRF (cookie mode) bila form belum memuatnya.
        if (!$form.find('input[name="csrf_test_name"]').length) {
            $form.append($('<input>', { type: 'hidden', name: 'csrf_test_name', value: currentCsrf() }));
        }

        $btn.prop('disabled', true).addClass('opacity-60');

        $.ajax({
            url: url,
            type: $form.attr('method') || 'POST',
            data: new FormData($form[0]),
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                if (res.status === 'success') {
                    toastAlpine('success', 'Berhasil', res.message);
                    closeModal();
                    if (res.data && res.data.redirect) {
                        window.location.href = res.data.redirect;
                        return;
                    }
                    if (window.DataTable && $.fn.DataTable.isDataTable('#data-table')) {
                        $('#data-table').DataTable().ajax.reload(null, false);
                    } else if (!window.optsNoReload) {
                        window.location.reload();
                    }
                    if (typeof optsOnSaved === 'function') optsOnSaved(res);
                    $(document).trigger('kos:saved', res);
                } else {
                    showErrors($form, res.errors, res.message);
                    toastAlpine('error', 'Gagal', res.message);
                }
            },
            error: function (xhr) {
                const res = xhr.responseJSON || {};
                showErrors($form, res.errors, res.message);
                toastAlpine('error', 'Gagal', res.message || 'Terjadi kesalahan server.');
            },
            complete: function () {
                $btn.prop('disabled', false).removeClass('opacity-60');
            },
        });
    });

    // Halaman reload setelah sukses bila tidak ada tabel DataTables
    // (kecuali halaman menyetel window.optsNoReload = true).
    var optsReload = true;

    function showErrors($form, errors, message) {
        $form.find('.form-error').remove();
        $form.find('.border-red-500').removeClass('border-red-500');
        if (!errors) return;
        $.each(errors, function (name, msg) {
            let $input = $form.find('[name="' + name + '"]');
            if (!$input.length && name.indexOf('.') > -1) {
                $input = $form.find('[name="' + name.replace(/\./g, '\\.') + '"]');
            }
            if ($input.length) {
                $input.addClass('border-red-500');
                $input.last().after('<p class="form-error">' + msg + '</p>');
            }
        });
    }
    window.showErrors = showErrors;

    // --------------------------------------------------
    // Tombol aksi yang membuka form di modal
    //   .js-edit    → data-url, data-title (bawaan DataTable::editDelete)
    //   .js-pay     → data-invoice  (form penerimaan pembayaran tagihan)
    //   .js-reject  → data-payment  (form penolakan pembayaran)
    //   .js-deduct  → data-deposit  (form pemotongan deposit)
    //   .js-refund  → data-deposit  (form pengembalian deposit)
    //   .js-modal   → data-url, data-title (universal)
    // --------------------------------------------------
    $(document).on('click', '.js-modal, .js-edit', function (e) {
        e.preventDefault();
        const $t = $(this);
        openModalForm({
            title: $t.data('title') || 'Ubah Data',
            url: $t.attr('data-url') || $t.attr('href'),
        });
    });

    const modalActions = {
        '.js-pay':    { title: 'Terima Pembayaran', url: (id) => '/manager/invoices/' + id + '/pay' },
        '.js-reject': { title: 'Tolak Pembayaran',  url: (id) => '/manager/payments/' + id + '/reject' },
        '.js-deduct': { title: 'Potong Deposit',     url: (id) => '/manager/deposits/' + id + '/deduct' },
        '.js-refund': { title: 'Kembalikan Deposit', url: (id) => '/manager/deposits/' + id + '/refund' },
    };

    $.each(modalActions, function (sel, cfg) {
        $(document).on('click', sel, function (e) {
            e.preventDefault();
            const $t = $(this);
            const id = $t.attr('data-invoice') || $t.attr('data-payment') || $t.attr('data-deposit');
            openModalForm({ title: $t.data('title') || cfg.title, url: cfg.url(id) });
        });
    });

    // --------------------------------------------------
    // Sidebar mobile
    // --------------------------------------------------
    $('#btn-sidebar').on('click', function () {
        $('#sidebar').toggleClass('-translate-x-full');
        $('#sidebar-overlay').toggleClass('hidden');
    });
    $('#sidebar-overlay').on('click', function () {
        $('#sidebar').addClass('-translate-x-full');
        $(this).addClass('hidden');
    });

    // --------------------------------------------------
    // Property switcher
    // --------------------------------------------------
    $(document).on('change', '#property-switcher', function () {
        $.post('/api/property-switch', { property_id: $(this).val() }, function () {
            window.location.reload();
        }).fail(function () {
            toastAlpine('error', 'Gagal', 'Tidak dapat berganti properti.');
        });
    });

    // --------------------------------------------------
    // Dropdown profil & notifikasi
    // --------------------------------------------------
    $('#btn-profile').on('click', function (e) {
        e.stopPropagation();
        $('#profile-panel').toggleClass('hidden');
        $('#notif-panel').addClass('hidden');
    });
    $('#btn-notif').on('click', function (e) {
        e.stopPropagation();
        $('#notif-panel').toggleClass('hidden');
        $('#profile-panel').addClass('hidden');
        if (!$('#notif-panel').hasClass('hidden')) loadNotifications();
    });
    $(document).on('click', function () {
        $('#profile-panel, #notif-panel').addClass('hidden');
    });
    $(document).on('click', '#notif-panel, #profile-panel', function (e) {
        e.stopPropagation();
    });

    function loadNotifications() {
        $.getJSON('/api/notifications', function (res) {
            const $list = $('#notif-list');
            $list.empty();
            if (!res.data || !res.data.length) {
                $list.html('<div class="px-4 py-6 text-center text-sm text-slate-400">Tidak ada notifikasi.</div>');
                return;
            }
            res.data.forEach(function (n) {
                $list.append(
                    '<a href="' + (n.link || '#') + '" class="block border-b border-slate-50 px-4 py-3 hover:bg-slate-50' +
                    (n.is_read == 1 ? ' opacity-60' : '') + '">' +
                    '<p class="text-sm font-semibold text-slate-700">' + n.title + '</p>' +
                    '<p class="mt-0.5 text-xs text-slate-500">' + n.message + '</p></a>'
                );
            });
        });
    }

    $(document).on('click', '#notif-read-all', function () {
        $.post('/api/notifications/read', function () {
            $('#notif-badge').addClass('hidden').text('');
            loadNotifications();
        });
    });

    // Polling notifikasi tiap 60 detik
    setInterval(function () {
        $.getJSON('/api/notifications', function (res) {
            if (res.data) {
                const unread = res.data.filter(function (n) { return n.is_read != 1; }).length;
                const $badge = $('#notif-badge');
                if (unread > 0) $badge.removeClass('hidden').text(unread);
                else $badge.addClass('hidden').text('');
            }
        });
    }, 60000);

    // --------------------------------------------------
    // Tombol aksi data (hapus / aksi khusus) via POST
    // --------------------------------------------------
    $(document).on('click', '.action-post', function (e) {
        e.preventDefault();
        const $el = $(this);
        confirmSwal({
            title: $el.data('confirm') || 'Yakin melanjutkan?',
            text: $el.data('text') || '',
            danger: $el.data('danger') !== false,
            confirm: $el.data('confirm-label') || 'Ya, lanjutkan',
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post($el.attr('href'), function (res) {
                if (res.status === 'success') {
                    toastAlpine('success', 'Berhasil', res.message);
                    if (res.data && res.data.redirect) {
                        window.location.href = res.data.redirect;
                        return;
                    }
                    if (window.DataTable && $.fn.DataTable.isDataTable('#data-table')) {
                        $('#data-table').DataTable().ajax.reload(null, false);
                    } else {
                        window.location.reload();
                    }
                } else {
                    toastAlpine('error', 'Gagal', res.message);
                }
            }).fail(function (xhr) {
                toastAlpine('error', 'Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan server.');
            });
        });
        return false;
    });
})();
