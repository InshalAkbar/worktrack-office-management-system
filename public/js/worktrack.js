/* ===========================================================
   WORKTRACK - main JavaScript (jQuery + small helper library)
   Every block has a comment, so it is easy to explain.
   =========================================================== */
window.WT = window.WT || {};

$(function () {

    /* ---------- 1. Hide the page loader + start scroll animations (AOS) ---------- */
    $('#pageLoader').addClass('hide');
    if (window.AOS) AOS.init({ duration: 650, once: true, offset: 40 });

    /* ---------- 2. Sidebar open / close ---------- */
    // Desktop: collapse and remember the choice. Mobile: slide in with a dark overlay.
    const $body = $('body');
    if (localStorage.getItem('wt-sidebar') === 'collapsed' && window.innerWidth >= 992) {
        $body.addClass('sidebar-collapsed');
    }
    $('#sidebarToggle').on('click', function () {
        if (window.innerWidth >= 992) {
            $body.toggleClass('sidebar-collapsed');
            localStorage.setItem('wt-sidebar', $body.hasClass('sidebar-collapsed') ? 'collapsed' : 'open');
        } else {
            $body.toggleClass('sidebar-open');
        }
    });
    $('.wt-overlay').on('click', () => $body.removeClass('sidebar-open'));

    /* ---------- 3. Live clock in the top bar ---------- */
    function tickClock() {
        const now = new Date();
        $('#liveTime').text(now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' }));
        $('#liveDate').text(now.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' }));
    }
    tickClock();
    setInterval(tickClock, 1000);

    /* ---------- 4. Greeting based on the hour ---------- */
    $('[data-greeting]').each(function () {
        const h = new Date().getHours();
        const word = h < 12 ? 'Good morning' : (h < 17 ? 'Good afternoon' : 'Good evening');
        $(this).text(word + ', ' + $(this).data('greeting'));
    });

    /* ---------- 5. Count-up numbers ---------- */
    // <span data-count="1500" data-prefix="Rs. " data-decimals="0"></span>
    function countUp($el) {
        const target = parseFloat($el.data('count')) || 0;
        const decimals = parseInt($el.data('decimals')) || 0;
        const prefix = $el.data('prefix') || '';
        const duration = 1300;
        const start = performance.now();

        function step(now) {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);          // ease-out curve
            const value = target * eased;
            $el.text(prefix + value.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }));
            if (progress < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }
    $('[data-count]').each(function () { countUp($(this)); });

    /* ---------- 6. DataTables on every table with class .data-table ---------- */
    WT.tables = {};
    $('.data-table').each(function () {
        const $t = $(this);
        const noSort = $t.find('th.no-sort').map(function () { return $(this).index(); }).get();

        const table = $t.DataTable({
            pageLength: parseInt($t.data('page-length')) || 10,
            lengthMenu: [5, 10, 25, 50],
            order: $t.data('order-col') !== undefined ? [[parseInt($t.data('order-col')), $t.data('order-dir') || 'asc']] : [],
            columnDefs: [{ orderable: false, targets: noSort }],
            autoWidth: false,
            language: {
                search: '', searchPlaceholder: 'Search...',
                lengthMenu: 'Show _MENU_',
                emptyTable: 'No records found',
                info: 'Showing _START_ to _END_ of _TOTAL_',
            },
            dom: "<'dt-top d-flex flex-wrap justify-content-between gap-2'<'d-flex gap-2'l><'d-flex'f>>" +
                 "t" +
                 "<'dt-bottom d-flex flex-wrap justify-content-between align-items-center'<'text-muted small'i>p>",
        });
        WT.tables[$t.attr('id') || ('table' + Math.random())] = table;
    });

    // Filter buttons: <button data-filter-table="tasksTable" data-filter-col="5" data-filter-value="Pending">
    $(document).on('click', '[data-filter-table]', function () {
        const $btn = $(this);
        const table = WT.tables[$btn.data('filter-table')];
        if (!table) return;
        const value = String($btn.data('filter-value') || '');
        // regex "^value$" matches the exact text of the status column
        table.column(parseInt($btn.data('filter-col'))).search(value ? '^' + value + '$' : '', true, false).draw();
        $btn.closest('.filter-group').find('.btn').removeClass('btn-primary').addClass('btn-soft');
        $btn.removeClass('btn-soft').addClass('btn-primary');
    });

    /* ---------- 7. Flash messages as toasts (SweetAlert2) ---------- */
    if (window.Swal && window.WT_FLASH) {
        const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, timerProgressBar: true });
        if (WT_FLASH.success) Toast.fire({ icon: 'success', title: WT_FLASH.success });
        if (WT_FLASH.error) Toast.fire({ icon: 'error', title: WT_FLASH.error });
    }

    /* ---------- 8. Confirm before dangerous actions ---------- */
    // <form class="js-confirm" data-title="Delete employee?" data-text="..."> ... </form>
    $(document).on('submit', 'form.js-confirm', function (e) {
        const form = this;
        if (form.dataset.confirmed) return;           // already confirmed
        e.preventDefault();
        Swal.fire({
            title: $(form).data('title') || 'Are you sure?',
            text: $(form).data('text') || 'This action cannot be undone.',
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#008060',
            confirmButtonText: $(form).data('confirm') || 'Yes, continue', cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) { form.dataset.confirmed = '1'; form.submit(); }
        });
    });

    /* ---------- 9. Stop double clicks: disable the submit button after the first click ---------- */
    $(document).on('submit', 'form', function (e) {
        if (e.isDefaultPrevented()) return;           // another script stopped this submit
        const form = this;
        setTimeout(function () {
            if (form.dataset.confirmed === undefined && $(form).hasClass('js-confirm')) return;
            $(form).find('button[type=submit]').not('.no-lock').prop('disabled', true)
                .each(function () { $(this).data('old', $(this).html()).html('<span class="spinner-border spinner-border-sm me-1"></span>Please wait'); });
        }, 10);
    });

    /* ---------- 10. Deadline countdown ---------- */
    // <span class="countdown" data-deadline="2026-11-10T18:00:00+05:00" data-done="0"></span>
    function updateCountdowns() {
        const now = Date.now();
        $('.countdown').each(function () {
            const $c = $(this);
            if (String($c.data('done')) === '1') { $c.text('Completed').attr('class', 'countdown done'); return; }

            const diff = new Date($c.data('deadline')).getTime() - now;
            const abs = Math.abs(diff);
            const d = Math.floor(abs / 86400000);
            const h = Math.floor(abs % 86400000 / 3600000);
            const m = Math.floor(abs % 3600000 / 60000);
            const s = Math.floor(abs % 60000 / 1000);
            const text = (d ? d + 'd ' : '') + h + 'h ' + m + 'm' + (d === 0 ? ' ' + s + 's' : '');

            if (diff < 0) {
                $c.text('Overdue by ' + text).attr('class', 'countdown late');
            } else {
                $c.text(text + ' left').attr('class', 'countdown ' + (diff < 86400000 ? 'soon' : 'ok'));
            }
        });
    }
    updateCountdowns();
    setInterval(updateCountdowns, 1000);

    /* ---------- 11. Running work timer (employee attendance) ---------- */
    // <span id="workTimer" data-start="2026-11-03T09:05:00+05:00"></span>
    const $timer = $('#workTimer');
    if ($timer.length) {
        const startMs = new Date($timer.data('start')).getTime();
        const pad = (n) => String(n).padStart(2, '0');
        const run = function () {
            const sec = Math.max(0, Math.floor((Date.now() - startMs) / 1000));
            $timer.text(pad(Math.floor(sec / 3600)) + ':' + pad(Math.floor(sec % 3600 / 60)) + ':' + pad(sec % 60));
        };
        run();
        setInterval(run, 1000);
    }

    /* ---------- 12. Image preview before upload ---------- */
    // <input type="file" data-preview="#photoPreview">
    $(document).on('change', 'input[data-preview]', function () {
        const file = this.files[0];
        const $img = $($(this).data('preview'));
        if (file && $img.length) {
            const reader = new FileReader();
            reader.onload = (e) => $img.attr('src', e.target.result).removeClass('d-none');
            reader.readAsDataURL(file);
        }
    });

    /* ---------- 13. Show / hide password ---------- */
    $(document).on('click', '.toggle-password', function () {
        const $input = $($(this).data('target'));
        const show = $input.attr('type') === 'password';
        $input.attr('type', show ? 'text' : 'password');
        $(this).find('i').toggleClass('bi-eye bi-eye-slash');
    });
});

/* ===========================================================
   Chart helpers (Chart.js). Used on the dashboards.
   =========================================================== */
WT.colors = ['#008060', '#2563eb', '#f59e0b', '#7c3aed', '#ef4444', '#0ea5e9'];

// Donut chart
WT.doughnut = function (id, labels, data, colors) {
    const el = document.getElementById(id);
    if (!el || !window.Chart) return;
    new Chart(el, {
        type: 'doughnut',
        data: { labels: labels, datasets: [{ data: data, backgroundColor: colors || WT.colors, borderWidth: 3, borderColor: '#fff' }] },
        options: { cutout: '68%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } }, animation: { duration: 1400 } },
    });
};

// Bar chart
WT.bar = function (id, labels, data, label, color) {
    const el = document.getElementById(id);
    if (!el || !window.Chart) return;
    new Chart(el, {
        type: 'bar',
        data: { labels: labels, datasets: [{ label: label, data: data, backgroundColor: color || '#008060', borderRadius: 8, maxBarThickness: 38 }] },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef1f4' } }, x: { grid: { display: false } } },
            animation: { duration: 1200 },
        },
    });
};

// If the browser shows a cached page when pressing "Back", reload so buttons are not stuck in "Please wait"
window.addEventListener('pageshow', function (e) { if (e.persisted) window.location.reload(); });

/* ===========================================================
   ADVANCED FEATURES
   dark mode, command palette, kanban drag & drop, confetti,
   live earnings, password strength, 3D tilt, ripple
   =========================================================== */
$(function () {

    /* ---------- A. Dark / light theme ---------- */
    // The saved theme is applied in <head> (so there is no white flash). Here we only handle the button.
    function paintThemeIcon() {
        const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        $('#themeToggle i').attr('class', dark ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill');
    }
    WT.toggleTheme = function () {
        const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', next);
        localStorage.setItem('wt-theme', next);
        paintThemeIcon();
        if (document.querySelector('canvas')) location.reload();   // charts need new colours
    };
    $('#themeToggle').on('click', WT.toggleTheme);
    paintThemeIcon();

    /* ---------- B. Command palette (Ctrl+K or "/") ---------- */
    const commands = window.WT_COMMANDS || [];
    const $pal = $('#cmdPalette'), $input = $('#cmdInput'), $list = $('#cmdList');
    let shown = [], active = 0;

    // Fuzzy match: every letter of the query must appear in order. Lower score = better match.
    function score(text, query) {
        text = text.toLowerCase(); query = query.toLowerCase();
        if (!query) return 0;
        const direct = text.indexOf(query);
        if (direct !== -1) return direct;                    // normal "contains" match wins
        let pos = -1, total = 0;
        for (const ch of query) {
            const found = text.indexOf(ch, pos + 1);
            if (found === -1) return -1;
            total += found - pos; pos = found;
        }
        return 100 + total;
    }
    function renderPalette() {
        const q = $input.val().trim();
        shown = commands
            .map(c => ({ c: c, s: score(c.label + ' ' + (c.keywords || ''), q) }))
            .filter(x => x.s >= 0).sort((a, b) => a.s - b.s).map(x => x.c);
        active = 0;
        $list.html(shown.length ? shown.map((c, i) =>
            '<div class="cmd-item' + (i === 0 ? ' active' : '') + '" data-i="' + i + '"><i class="bi ' + c.icon + '"></i><span>' + c.label + '</span><small>' + (c.hint || '') + '</small></div>'
        ).join('') : '<div class="empty-state py-4">Nothing found</div>');
    }
    function setActive(i) {
        if (!shown.length) return;
        active = (i + shown.length) % shown.length;
        $list.find('.cmd-item').removeClass('active').eq(active).addClass('active')[0].scrollIntoView({ block: 'nearest' });
    }
    function runCommand(c) {
        if (!c) return;
        closePalette();
        if (c.action === 'theme') WT.toggleTheme();
        else if (c.url) window.location.href = c.url;
    }
    function openPalette() { $pal.addClass('open'); $input.val('').focus(); renderPalette(); }
    function closePalette() { $pal.removeClass('open'); }

    $('.js-open-palette').on('click', openPalette);
    $pal.on('click', function (e) { if (e.target === this) closePalette(); });
    $input.on('input', renderPalette);
    $list.on('click', '.cmd-item', function () { runCommand(shown[$(this).data('i')]); });
    $list.on('mousemove', '.cmd-item', function () { setActive($(this).data('i')); });
    $(document).on('keydown', function (e) {
        const typing = /input|textarea|select/i.test(e.target.tagName);
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); $pal.hasClass('open') ? closePalette() : openPalette(); return; }
        if (e.key === '/' && !typing) { e.preventDefault(); openPalette(); return; }
        if (!$pal.hasClass('open')) return;
        if (e.key === 'Escape') closePalette();
        if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
        if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
        if (e.key === 'Enter') { e.preventDefault(); runCommand(shown[active]); }
    });

    /* ---------- C. Confetti ---------- */
    WT.celebrate = function () {
        if (!window.confetti) return;
        const end = Date.now() + 900;
        (function frame() {
            confetti({ particleCount: 6, angle: 60, spread: 60, origin: { x: 0 }, colors: ['#008060', '#35e0b1', '#f59e0b', '#2563eb'] });
            confetti({ particleCount: 6, angle: 120, spread: 60, origin: { x: 1 }, colors: ['#008060', '#35e0b1', '#f59e0b', '#2563eb'] });
            if (Date.now() < end) requestAnimationFrame(frame);
        })();
    };
    if (window.WT_FLASH && WT_FLASH.confetti) setTimeout(WT.celebrate, 350);

    /* ---------- D. Live earnings ticker (check-in card) ---------- */
    // <b id="earnToday" data-rate="0.0123" data-start="...">  rate = money earned per second
    const $earn = $('#earnToday');
    if ($earn.length) {
        const startMs = new Date($earn.data('start')).getTime();
        const ratePerSec = parseFloat($earn.data('rate')) || 0;
        const cur = $earn.data('currency') || '';
        const tick = function () {
            const secs = Math.max(0, (Date.now() - startMs) / 1000);
            $earn.text(cur + ' ' + (secs * ratePerSec).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        };
        tick(); setInterval(tick, 1000);
    }

    /* ---------- E. Password strength meter ---------- */
    // <input type="password" data-strength> -> a coloured bar appears under it
    $('input[data-strength]').each(function () {
        const $field = $(this);
        const $anchor = $field.closest('.input-group').length ? $field.closest('.input-group') : $field;
        const $meter = $('<div class="strength-meter"><span></span></div><div class="strength-text text-muted mt-1"></div>').insertAfter($anchor);
        $field.on('input', function () {
            const v = this.value;
            let points = 0;
            if (v.length >= 8) points++;
            if (v.length >= 12) points++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) points++;
            if (/\d/.test(v)) points++;
            if (/[^A-Za-z0-9]/.test(v)) points++;
            const levels = [['0%', '#e5e7eb', ''], ['25%', '#ef4444', 'Weak'], ['50%', '#f59e0b', 'Fair'], ['75%', '#3b82f6', 'Good'], ['100%', '#008060', 'Strong'], ['100%', '#008060', 'Very strong']];
            const lvl = v ? levels[Math.max(1, points)] : levels[0];
            $meter.eq(0).find('span').css({ width: lvl[0], background: lvl[1] });
            $meter.eq(1).text(lvl[2]).css('color', lvl[1]);
        });
    });

    /* ---------- F. 3D tilt on stat cards ---------- */
    $('.stat-card').on('mousemove', function (e) {
        const r = this.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
        this.style.transform = 'perspective(700px) rotateX(' + (-y * 7) + 'deg) rotateY(' + (x * 7) + 'deg) translateY(-3px)';
    }).on('mouseleave', function () { this.style.transform = ''; });

    /* ---------- G. Button ripple ---------- */
    $(document).on('click', '.btn', function (e) {
        const $b = $(this), r = this.getBoundingClientRect(), size = Math.max(r.width, r.height);
        $('<span class="ripple"></span>').css({ width: size, height: size, left: e.clientX - r.left - size / 2, top: e.clientY - r.top - size / 2 })
            .appendTo($b).on('animationend', function () { $(this).remove(); });
    });

    /* ---------- H. Kanban board (drag & drop + AJAX) ---------- */
    const $views = $('[data-view-toggle]');
    function showView(v) {
        $('#listView').toggleClass('d-none', v !== 'list');
        $('#boardView').toggleClass('d-none', v !== 'board');
        $views.removeClass('active').filter('[data-view-toggle="' + v + '"]').addClass('active');
        localStorage.setItem('wt-task-view', v);
        if (v === 'list') $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    }
    if ($views.length) {
        showView(localStorage.getItem('wt-task-view') || 'list');
        $views.on('click', function () { showView($(this).data('view-toggle')); });
    }

    const csrf = $('meta[name=csrf-token]').attr('content');
    let dragged = null;

    function refreshBoard() {
        $('.kcol').each(function () {
            const n = $(this).find('.kcard').length;
            $(this).find('.kcount').text(n);
            $(this).find('.kempty').toggle(n === 0);
        });
    }
    // Send a request that expects JSON back
    function api(url, method, body) {
        return fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body || {}),
        }).then(async res => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || 'Something went wrong');
            return data;
        });
    }
    const toast = (icon, title) => Swal.fire({ toast: true, position: 'top-end', icon: icon, title: title, showConfirmButton: false, timer: 2800, timerProgressBar: true });

    $(document).on('dragstart', '.kcard[draggable=true]', function (e) {
        dragged = this; $(this).addClass('dragging');
        e.originalEvent.dataTransfer.effectAllowed = 'move';
        e.originalEvent.dataTransfer.setData('text/plain', this.dataset.id);
    });
    $(document).on('dragend', '.kcard', function () { $(this).removeClass('dragging'); $('.kcol').removeClass('over'); });
    $(document).on('dragover', '.kcol', function (e) { e.preventDefault(); $(this).addClass('over'); });
    $(document).on('dragleave', '.kcol', function (e) { if (!this.contains(e.relatedTarget)) $(this).removeClass('over'); });

    $(document).on('drop', '.kcol', async function (e) {
        e.preventDefault();
        const $col = $(this).removeClass('over');
        if (!dragged) return;
        const card = dragged, $card = $(card);
        const from = card.dataset.status, to = $col.data('status'), can = card.dataset.can;
        if (from === to) return;

        const moveCard = (newStatus, can2) => {
            card.dataset.status = newStatus; card.dataset.can = can2;
            if (!can2) card.setAttribute('draggable', 'false');
            $col.find('.kbody').append($card.addClass('dropped'));
            setTimeout(() => $card.removeClass('dropped'), 500);
            refreshBoard();
        };

        try {
            if (can === 'member') {
                // Employee moves his own task. "Completed" is not allowed: manager must approve.
                if (to === 'Completed') return toast('info', 'Only your manager can complete a task. Drop it in "Waiting for Approval".');
                const res = await api(card.dataset.statusUrl, 'PATCH', { status: to });
                moveCard(to, 'member'); toast('success', res.message);
            } else if (can === 'review') {
                // Manager reviews a task that is waiting for approval
                if (to === 'Completed') {
                    const res = await api(card.dataset.approveUrl, 'POST');
                    moveCard('Completed', ''); toast('success', res.message); WT.celebrate();
                } else if (to === 'In Progress') {
                    const ask = await Swal.fire({ title: 'Send back to employee', input: 'textarea', inputLabel: 'What should be fixed?',
                        showCancelButton: true, confirmButtonColor: '#008060', inputValidator: v => !v ? 'Please write a short note' : null });
                    if (!ask.isConfirmed) return;
                    const res = await api(card.dataset.rejectUrl, 'POST', { rejection_note: ask.value });
                    moveCard('In Progress', ''); toast('success', res.message);
                } else {
                    toast('info', 'Drop it in "Completed" to approve or "In Progress" to send back.');
                }
            } else {
                toast('info', 'You cannot move this task.');
            }
        } catch (err) {
            toast('error', err.message);
        }
    });
    refreshBoard();
});
