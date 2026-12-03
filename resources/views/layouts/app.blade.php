<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SIPADA Dishub Kab. Tegal</title>
 <link rel="icon" type="image/png" href="{{ asset('images/dishub.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/sipada.css') }}?v={{ filemtime(public_path('css/sipada.css')) }}">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-logo big">
                <img class="logo-pemkab" src="{{ asset('images/pemkab.png') }}" alt="Logo Pemerintah Kabupaten Tegal">
                <img src="{{ asset('images/dishub.png') }}" alt="Logo Dinas Perhubungan">
            </span>
            <span class="brand-text">
                <strong>SIPADA</strong>
                <small class="brand-long">Sistem Informasi Pengelolaan Data</small>
                <small>Dinas Perhubungan Kab. Tegal</small>
            </span>
        </a>

        <button class="burger" id="burger" aria-label="Menu">@include('partials.icon', ['name' => 'menu'])</button>

        <nav class="nav" id="nav">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>

            @foreach (\App\Models\Unit::BIDANG as $key => $label)
                @continue(!isset($navGroups[$key]))
                <div class="dropdown">
                    <a href="#" class="nav-link {{ ((request()->route('unit') instanceof \App\Models\Unit && request()->route('unit')->bidang === $key) || request()->route('bidang') === $key) ? 'active' : '' }}">{{ $label }} @include('partials.icon', ['name' => 'chevron-down'])</a>
                    <ul class="menu">
                        @foreach ($navGroups[$key] as $u)
                            <li class="has-sub">
                                <a href="#">{{ $u->name }} @include('partials.icon', ['name' => 'chevron-right'])</a>
                                {{-- Hanya tahun yang punya dokumen di seksi ini (seksi kosong: tahun ini saja).
                                     Sampai 5 tahun: list ke bawah. 6 tahun ke atas: grid 3 kolom, 12 per halaman. --}}
                                @php($onUnit = request()->route('unit') instanceof \App\Models\Unit && request()->route('unit')->is($u))
                                @php($unitYears = $navUnitYears[$u->id] ?? [now()->year])
                                @php($asList = count($unitYears) <= 5)
                                <div class="submenu year-menu {{ $asList ? 'is-list' : '' }}" @unless ($asList) data-year-menu @endunless>
                                    @unless ($asList)
                                        <div class="yp-head">
                                            <button type="button" class="yp-nav" data-dir="-1" aria-label="Tahun lebih baru">@include('partials.icon', ['name' => 'chevron-left'])</button>
                                            <span class="yp-range"></span>
                                            <button type="button" class="yp-nav" data-dir="1" aria-label="Tahun lebih lama">@include('partials.icon', ['name' => 'chevron-right'])</button>
                                        </div>
                                    @endunless
                                    <div class="yp-grid">
                                        @foreach ($unitYears as $y)
                                            <a href="{{ route('units.show', [$u, $y]) }}"
                                               class="yp-year {{ $onUnit && (int) request()->route('year') === $y ? 'selected' : '' }} {{ $y == now()->year ? 'current' : '' }}">{{ $y }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach

            @if (auth()->user()->isSuperadmin())
                <div class="dropdown">
                    <a href="#" class="nav-link {{ request()->routeIs('manage.*') ? 'active' : '' }}">Kelola @include('partials.icon', ['name' => 'chevron-down'])</a>
                    <ul class="menu">
                        <li><a href="{{ route('manage.users.index') }}">Akun</a></li>
                        <li><a href="{{ route('manage.classifications.index') }}">Jenis Klasifikasi Dokumen</a></li>
                        <li><a href="{{ route('manage.activity.index') }}">Riwayat Aktivitas</a></li>
                    </ul>
                </div>
            @endif
        </nav>

        @php($me = auth()->user())
        <div class="dropdown userdrop">
            <a href="#" class="user-trigger" aria-label="Menu akun">
                <span class="avatar">{{ strtoupper(mb_substr($me->name, 0, 1)) }}</span>
                <span class="user-meta"><strong>{{ $me->name }}</strong>@include('partials.role-badge', ['user' => $me])</span>
                @include('partials.icon', ['name' => 'chevron-down'])
            </a>
            <ul class="menu menu-right">
                <li class="menu-head">
                    <span class="avatar">{{ strtoupper(mb_substr($me->name, 0, 1)) }}</span>
                    <span class="menu-id">
                        <strong>{{ $me->name }}</strong>
                        <span class="menu-sub">
                            <small>{{ '@' . $me->username }}</small>
                            @include('partials.role-badge', ['user' => $me])
                        </span>
                    </span>
                </li>
                <li><a href="{{ route('account.password') }}">@include('partials.icon', ['name' => 'key-round']) Ganti Password</a></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button type="submit" class="menu-btn danger">@include('partials.icon', ['name' => 'log-out']) Keluar</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

<main class="container page">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    {{-- Halaman form menampilkan daftar error-nya sendiri --}}
    @if ($errors->has('session'))
        <div class="alert alert-error">{{ $errors->first('session') }}</div>
    @elseif ($errors->any() && ! request()->routeIs('documents.create', 'documents.edit', 'manage.users.create', 'manage.users.edit', 'account.password'))
        <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif
    @yield('content')
</main>

<footer class="footer">
    <strong>PEMERINTAH KABUPATEN TEGAL — DINAS PERHUBUNGAN</strong>
    <span>Jalan Gatot Subroto Komplek Terminal Dukuhsalam, Kabupaten Tegal, Jawa Tengah 52255</span>
</footer>

{{--
    Popup konfirmasi (pengganti confirm() bawaan browser). Pakai <dialog> bawaan, tanpa library.
    Pemakaian di form: data-confirm="Judul?" data-confirm-text="Keterangan (opsional)"
                       data-confirm-ok="Hapus" data-confirm-tone="danger|primary"
                       data-confirm-items='["Nama 1","Nama 2"]' (opsional: daftar yang dipilih, tampil maks. 5 lalu tombol "Tampilkan semua")
--}}
<dialog id="confirmDialog" class="modal" aria-labelledby="confirmTitle">
    <form method="dialog" class="modal-box">
        <div class="modal-head">
            <span class="modal-icon" id="confirmIcon">@include('partials.icon', ['name' => 'triangle-alert'])</span>
            <div>
                <h3 id="confirmTitle">Konfirmasi</h3>
                <p id="confirmText"></p>
            </div>
        </div>
        <ul class="modal-list" id="confirmList" hidden></ul>
        <button type="button" class="modal-more" id="confirmMore" hidden></button>
        <div class="modal-actions">
            <button value="cancel" class="btn btn-ghost" id="confirmCancel">Batal</button>
            <button value="ok" class="btn btn-solid-danger" id="confirmOk">Ya, lanjutkan</button>
        </div>
    </form>
</dialog>

<script>
    // Popup konfirmasi: mengembalikan Promise<boolean>
    const confirmDialog = (() => {
        const dlg = document.getElementById('confirmDialog');
        const el = id => document.getElementById(id);
        // Klik area blur di luar kotak = Batal
        dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close('cancel'); });
        const LIMIT = 5;
        const list = el('confirmList'), more = el('confirmMore');

        // Daftar item terpilih: tampil maks. 5, sisanya lewat tombol "Tampilkan semua" (kotak tetap setinggi 5 baris, bisa scroll)
        const renderItems = items => {
            list.replaceChildren(...items.map((name, i) => {
                const li = document.createElement('li');
                li.textContent = name;
                li.hidden = i >= LIMIT;
                return li;
            }));
            list.hidden = items.length === 0;
            list.classList.remove('expanded');
            more.hidden = items.length <= LIMIT;
            more.textContent = 'Tampilkan ' + (items.length - LIMIT) + ' lainnya';
        };
        more.addEventListener('click', () => {
            list.querySelectorAll('li[hidden]').forEach(li => li.hidden = false);
            list.classList.add('expanded');
            more.hidden = true;
        });

        return ({ title, text = '', ok = 'Lanjutkan', tone = 'danger', items = [] }) => new Promise(resolve => {
            el('confirmTitle').textContent = title;
            el('confirmText').textContent = text;
            el('confirmText').hidden = !text;
            renderItems(items);
            el('confirmOk').textContent = ok;
            el('confirmOk').className = 'btn ' + (tone === 'primary' ? 'btn-primary' : 'btn-solid-danger');
            el('confirmIcon').className = 'modal-icon ' + tone;
            dlg.returnValue = 'cancel';
            dlg.addEventListener('close', () => resolve(dlg.returnValue === 'ok'), { once: true });
            dlg.showModal();
            el('confirmCancel').focus();   // fokus awal di Batal: Enter tidak langsung menghapus
        });
    })();

    // Semua form dengan data-confirm otomatis memakai popup sebelum dikirim
    document.addEventListener('submit', async e => {
        const form = e.target;
        if (!form.dataset.confirm || form.dataset.confirmed) return;
        e.preventDefault();
        const yes = await confirmDialog({
            title: form.dataset.confirm, text: form.dataset.confirmText,
            ok: form.dataset.confirmOk, tone: form.dataset.confirmTone,
            items: form.dataset.confirmItems ? JSON.parse(form.dataset.confirmItems) : [],
        });
        if (yes) { form.dataset.confirmed = '1'; form.requestSubmit ? form.requestSubmit() : form.submit(); }
    });

    // Pilih banyak + hapus terpilih (partials/bulkbar). Popup tetap muncul dan menyebut jumlah + daftar nama.
    // Area hover/klik link judul (a.fill) di tabel = selebar teks terpanjang di kolomnya (lihat .fit-text di CSS).
    // Dihitung ulang saat halaman dibuka, ukuran layar berubah, dan baris baru dimuat (infinite scroll / pencarian).
    const syncFill = () => document.querySelectorAll('table').forEach(t => {
        const links = [...t.querySelectorAll('a.fill')];
        if (!links.length) return;
        t.style.removeProperty('--fit-w');
        t.style.setProperty('--fit-w', Math.ceil(Math.max(...links.map(a => a.getBoundingClientRect().width))) + 'px');
    });
    syncFill();
    document.fonts?.ready.then(syncFill);
    addEventListener('resize', syncFill);
    document.addEventListener('rows:changed', syncFill);

    // Checkbox dicari ulang setiap kali, jadi baris yang dimuat belakangan (infinite scroll / pencarian) ikut terhitung.
    // "Pilih semua" = semua baris yang sedang tampil.
    document.querySelectorAll('form[data-bulk]').forEach(form => {
        const selector = '.row-check[form="' + form.id + '"]';
        const checks = () => [...document.querySelectorAll(selector)];
        const all = document.querySelector('.check-all[data-for="' + form.id + '"]');
        const sync = () => {
            const list = checks(), picked = list.filter(c => c.checked), n = picked.length;
            form.querySelector('.bulk-count').textContent = n;
            form.hidden = n === 0;
            if (all) {
                all.disabled = list.length === 0;
                all.checked = n > 0 && n === list.length;
                all.indeterminate = n > 0 && n < list.length;
            }
            list.forEach(c => c.closest('tr')?.classList.toggle('row-selected', c.checked));
            form.dataset.confirm = 'Hapus ' + n + ' ' + form.dataset.bulk;
            form.dataset.confirmItems = JSON.stringify(picked.map(c => c.dataset.name));
        };
        all?.addEventListener('change', () => { checks().forEach(c => c.checked = all.checked); sync(); });
        document.addEventListener('change', e => { if (e.target.matches?.(selector)) sync(); });
        document.addEventListener('rows:changed', sync);   // dikirim partials/infinite-scroll setelah baris ditambah/diganti
        form.querySelector('.bulk-clear').addEventListener('click', () => { checks().forEach(c => c.checked = false); sync(); });
        sync();
    });

    /*
     * Pemilih tahun berbentuk grid (tanpa library). Dipasang di atas <select data-yearpicker>:
     * <select> asli tetap ada (disembunyikan), jadi onchange, submit form, dan validasi tetap jalan.
     */
    (() => {
        const PER_PAGE = 12, LIST_MAX = 5;
        const chevron = '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
        const arrow = d => '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="' + d + '"/></svg>';
        const thisYear = String(new Date().getFullYear());
        const pickers = [];
        const touchOnly = () => matchMedia('(hover: none)').matches;   // layar sentuh tanpa hover

        document.querySelectorAll('select[data-yearpicker]').forEach(select => {
            const wrap = document.createElement('div');
            wrap.className = 'yp';
            wrap.innerHTML =
                '<button type="button" class="yp-trigger" aria-haspopup="dialog" aria-expanded="false">' +
                    '<span class="yp-value"></span>' + chevron + '</button>' +
                '<div class="yp-pop" role="dialog" aria-label="Pilih tahun" hidden>' +
                    '<div class="yp-head">' +
                        '<button type="button" class="yp-nav" data-dir="-1" aria-label="Tahun lebih baru">' + arrow('m15 18-6-6 6-6') + '</button>' +
                        '<span class="yp-range"></span>' +
                        '<button type="button" class="yp-nav" data-dir="1" aria-label="Tahun lebih lama">' + arrow('m9 18 6-6-6-6') + '</button>' +
                    '</div>' +
                    '<div class="yp-grid"></div>' +
                '</div>';
            select.parentNode.insertBefore(wrap, select);
            wrap.appendChild(select);
            select.classList.add('yp-native');
            select.tabIndex = -1;

            const trigger = wrap.querySelector('.yp-trigger'), pop = wrap.querySelector('.yp-pop');
            const grid = wrap.querySelector('.yp-grid'), range = wrap.querySelector('.yp-range');
            const opts = [...select.options];
            const pages = Math.ceil(opts.length / PER_PAGE);
            // Sampai 5 pilihan: tampil sebagai list ke bawah (tanpa ‹ ›); 6 ke atas: grid
            if (opts.length <= LIST_MAX) pop.classList.add('yp-list');
            let page = 0;

            const showValue = () => { wrap.querySelector('.yp-value').textContent = select.selectedOptions[0]?.text ?? '—'; };
            const render = () => {
                const slice = opts.slice(page * PER_PAGE, (page + 1) * PER_PAGE);
                const texts = slice.map(o => o.text);
                range.textContent = texts.length > 1 ? texts[texts.length - 1] + ' – ' + texts[0] : (texts[0] ?? '');
                grid.replaceChildren(...slice.map(o => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = o.text;
                    b.className = 'yp-year' + (o.selected ? ' selected' : '') + (o.text === thisYear ? ' current' : '');
                    b.addEventListener('click', () => {
                        select.value = o.value;
                        showValue();
                        close();
                        select.dispatchEvent(new Event('change', { bubbles: true }));   // jalankan onchange asli
                    });
                    return b;
                }));
                wrap.querySelector('[data-dir="-1"]').disabled = page === 0;
                wrap.querySelector('[data-dir="1"]').disabled = page >= pages - 1;
            };
            const open = (focusGrid = true) => {
                if (!pop.hidden) return;
                pickers.forEach(p => p !== api && p.close());
                page = Math.max(0, Math.floor(select.selectedIndex / PER_PAGE));
                render();
                pop.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
                // Rata kanan jika popup keluar dari layar
                pop.classList.remove('yp-right');
                if (pop.getBoundingClientRect().right > innerWidth - 8) pop.classList.add('yp-right');
                if (focusGrid) (grid.querySelector('.selected') || grid.querySelector('button'))?.focus();
            };
            const close = () => { pop.hidden = true; trigger.setAttribute('aria-expanded', 'false'); };
            const api = { wrap, close };
            pickers.push(api);

            // Laptop/PC: muncul saat hover, hilang saat kursor pergi (jeda singkat supaya sempat pindah ke popup)
            let leaveTimer;
            wrap.addEventListener('mouseenter', () => { if (!touchOnly()) { clearTimeout(leaveTimer); open(false); } });
            wrap.addEventListener('mouseleave', () => { if (!touchOnly()) leaveTimer = setTimeout(close, 150); });

            // Klik: di HP membuka/menutup; di laptop/PC hanya membuka (untuk pengguna keyboard), tidak menutup
            trigger.addEventListener('click', () => {
                if (touchOnly()) { pop.hidden ? open() : close(); } else { open(); }
            });
            // Picker berada di dalam <label>: klik area kosong popup jangan diteruskan label ke tombol pemicu
            pop.addEventListener('click', e => { if (!e.target.closest('button')) e.preventDefault(); });
            wrap.querySelectorAll('.yp-nav').forEach(n => n.addEventListener('click', () => { page += Number(n.dataset.dir); render(); }));
            showValue();
        });

        // Submenu tahun di menu atas: grid yang sama, 12 tahun per halaman dengan tombol ‹ ›
        document.querySelectorAll('[data-year-menu]').forEach(menu => {
            const links = [...menu.querySelectorAll('.yp-year')];
            const pages = Math.max(1, Math.ceil(links.length / PER_PAGE));
            const pick = links.findIndex(a => a.classList.contains('selected'));
            const now = links.findIndex(a => a.classList.contains('current'));
            let page = Math.floor(Math.max(0, pick >= 0 ? pick : now) / PER_PAGE);

            const render = () => {
                const slice = links.slice(page * PER_PAGE, (page + 1) * PER_PAGE);
                links.forEach(a => a.hidden = !slice.includes(a));
                const t = slice.map(a => a.textContent.trim());
                menu.querySelector('.yp-range').textContent = t.length > 1 ? t[t.length - 1] + ' – ' + t[0] : (t[0] ?? '');
                menu.querySelector('[data-dir="-1"]').disabled = page === 0;
                menu.querySelector('[data-dir="1"]').disabled = page >= pages - 1;
            };
            menu.querySelectorAll('.yp-nav').forEach(b => b.addEventListener('click', e => {
                e.preventDefault();
                e.stopPropagation();   // jangan tutup menu
                page += Number(b.dataset.dir);
                render();
            }));
            render();
        });

        // Klik di luar atau Esc: tutup pemilih tahun
        document.addEventListener('click', e => pickers.forEach(p => { if (!p.wrap.contains(e.target)) p.close(); }));
        document.addEventListener('keydown', e => { if (e.key === 'Escape') pickers.forEach(p => p.close()); });
    })();

    /*
     * Dropdown daftar untuk filter (tanpa library). Dipasang di atas <select data-listpicker> (komponen filter-select):
     * - tinggi daftar maksimal data-rows baris (default 5), sisanya di-scroll dengan scrollbar tipis
     * - data-label: awalan saat filter aktif, mis. "Tahun: 2024" / "Tipe: PDF, Word" / "Tahun: 3 dipilih"
     * - <select multiple>: bisa pilih lebih dari satu; baris "data-all" (mis. "Semua tipe") mengosongkan pilihan.
     *   Pilihan baru diterapkan (change → form dikirim) saat dropdown ditutup, jadi tidak reload setiap klik.
     * <select> asli tetap ada (disembunyikan), jadi onchange & submit form tetap jalan.
     */
    (() => {
        const ROW = 36, GAP = 2;
        const chevron = '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
        const check = '<svg class="ico lp-check" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
        const touchOnly = () => matchMedia('(hover: none)').matches;
        const pickers = [];

        document.querySelectorAll('select[data-listpicker][multiple]').forEach(select => {
            const wrap = document.createElement('div');
            wrap.className = 'lp';
            wrap.innerHTML =
                '<button type="button" class="lp-trigger" aria-haspopup="listbox" aria-expanded="false"><span class="lp-value"></span>' + chevron + '</button>' +
                '<div class="lp-pop" hidden><div class="lp-list lp-multi" role="listbox" aria-multiselectable="true"></div></div>';
            select.parentNode.insertBefore(wrap, select);
            wrap.appendChild(select);
            select.classList.add('lp-native');
            select.tabIndex = -1;

            const trigger = wrap.querySelector('.lp-trigger'), pop = wrap.querySelector('.lp-pop'), list = wrap.querySelector('.lp-list');
            const rows = Number(select.dataset.rows || 5);
            list.style.maxHeight = (rows * ROW + (rows - 1) * GAP) + 'px';
            list.setAttribute('aria-label', select.getAttribute('aria-label') || '');

            const picked = () => [...select.options].filter(o => o.selected);
            const signature = () => picked().map(o => o.value).join('|');
            let applied = signature();   // pilihan yang sedang berlaku (sudah dikirim)

            const showValue = () => {
                const p = picked(), label = select.dataset.label;
                trigger.querySelector('.lp-value').textContent = p.length === 0 ? select.dataset.all
                    : label + ': ' + (p.length <= 2 ? p.map(o => o.text).join(', ') : p.length + ' dipilih');
                trigger.classList.toggle('active', p.length > 0);
            };
            const paint = () => {
                const none = picked().length === 0;
                list.querySelectorAll('.lp-item').forEach(b => {
                    const on = b.dataset.all !== undefined ? none : select.options[b.dataset.index].selected;
                    b.classList.toggle('selected', on);
                    b.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                showValue();
            };
            const close = () => {
                if (pop.hidden) return;
                pop.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
                // Terapkan hanya jika pilihannya berubah sejak terakhir dikirim
                if (signature() !== applied) {
                    applied = signature();
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
            };
            const open = (focusList = true) => {
                if (!pop.hidden) return;
                pickers.forEach(p => p !== api && p.close());
                pop.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
                pop.classList.remove('lp-right');
                if (pop.getBoundingClientRect().right > innerWidth - 8) pop.classList.add('lp-right');
                if (focusList) list.firstElementChild?.focus();
            };
            const api = { wrap, close };
            pickers.push(api);

            const item = (text, attrs) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'lp-item';
                b.setAttribute('role', 'option');
                b.innerHTML = '<span class="lp-box">' + check + '</span><span></span>';
                b.lastChild.textContent = text;
                Object.assign(b.dataset, attrs);
                list.append(b);
                return b;
            };
            // Baris "Semua …": kosongkan pilihan
            item(select.dataset.all, { all: '' }).addEventListener('click', () => {
                [...select.options].forEach(o => o.selected = false);
                paint();
            });
            [...select.options].forEach((o, i) => {
                item(o.text, { index: i }).addEventListener('click', () => { o.selected = !o.selected; paint(); });
            });

            let leaveTimer;
            wrap.addEventListener('mouseenter', () => { if (!touchOnly()) { clearTimeout(leaveTimer); open(false); } });
            wrap.addEventListener('mouseleave', () => { if (!touchOnly()) leaveTimer = setTimeout(close, 250); });
            trigger.addEventListener('click', () => { pop.hidden ? open() : close(); });
            list.addEventListener('keydown', e => {
                if (!['ArrowDown', 'ArrowUp'].includes(e.key)) return;
                e.preventDefault();
                const items = [...list.children], i = items.indexOf(document.activeElement);
                items[Math.min(items.length - 1, Math.max(0, i + (e.key === 'ArrowDown' ? 1 : -1)))]?.focus();
            });
            paint();
        });

        // Tombol "Reset filter" (komponen list-toolbar): tampil jika ada filter aktif; klik = kosongkan semua lalu kirim
        document.querySelectorAll('[data-filter-reset]').forEach(btn => {
            const selects = [...btn.form.querySelectorAll('select[data-listpicker]')];
            btn.hidden = !selects.some(s => [...s.options].some(o => o.selected && o.value !== ''));
            btn.addEventListener('click', () => {
                selects.forEach(s => [...s.options].forEach(o => o.selected = false));
                btn.form.submit();
            });
        });

        document.querySelectorAll('select[data-listpicker]:not([multiple])').forEach(select => {
            const wrap = document.createElement('div');
            wrap.className = 'lp';
            wrap.innerHTML =
                '<button type="button" class="lp-trigger" aria-haspopup="listbox" aria-expanded="false"><span class="lp-value"></span>' + chevron + '</button>' +
                '<div class="lp-pop" hidden><div class="lp-list" role="listbox"></div></div>';
            select.parentNode.insertBefore(wrap, select);
            wrap.appendChild(select);
            select.classList.add('lp-native');
            select.tabIndex = -1;

            const trigger = wrap.querySelector('.lp-trigger'), pop = wrap.querySelector('.lp-pop'), list = wrap.querySelector('.lp-list');
            const rows = Number(select.dataset.rows || 5);
            list.style.maxHeight = (rows * ROW + (rows - 1) * GAP) + 'px';
            list.setAttribute('aria-label', select.getAttribute('aria-label') || '');

            const showValue = () => {
                const o = select.selectedOptions[0], active = select.value !== '';
                trigger.querySelector('.lp-value').textContent = active && select.dataset.label ? select.dataset.label + ': ' + o.text : (o?.text ?? '');
                trigger.classList.toggle('active', active);
            };
            const close = () => { pop.hidden = true; trigger.setAttribute('aria-expanded', 'false'); };
            const open = (focusList = true) => {
                if (!pop.hidden) return;
                pickers.forEach(p => p !== api && p.close());
                pop.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
                // Rata kanan jika daftar keluar dari layar
                pop.classList.remove('lp-right');
                if (pop.getBoundingClientRect().right > innerWidth - 8) pop.classList.add('lp-right');
                // Pilihan yang aktif digeser ke tengah daftar
                const sel = list.querySelector('.selected');
                if (sel) list.scrollTop = sel.offsetTop - (list.clientHeight - sel.offsetHeight) / 2;
                if (focusList) (sel || list.firstElementChild)?.focus();
            };
            const api = { wrap, close };
            pickers.push(api);

            [...select.options].forEach(o => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'lp-item' + (o.selected ? ' selected' : '');
                b.setAttribute('role', 'option');
                b.setAttribute('aria-selected', o.selected ? 'true' : 'false');
                b.innerHTML = '<span></span>' + check;
                b.firstChild.textContent = o.text;
                b.addEventListener('click', () => {
                    select.value = o.value;
                    list.querySelectorAll('.lp-item').forEach(x => {
                        x.classList.toggle('selected', x === b);
                        x.setAttribute('aria-selected', x === b ? 'true' : 'false');
                    });
                    showValue();
                    close();
                    select.dispatchEvent(new Event('change', { bubbles: true }));   // jalankan onchange asli
                });
                list.append(b);
            });

            // Laptop/PC: muncul saat hover; HP: buka/tutup dengan tap. Klik di laptop hanya membuka (untuk keyboard).
            let leaveTimer;
            wrap.addEventListener('mouseenter', () => { if (!touchOnly()) { clearTimeout(leaveTimer); open(false); } });
            wrap.addEventListener('mouseleave', () => { if (!touchOnly()) leaveTimer = setTimeout(close, 150); });
            trigger.addEventListener('click', () => { if (touchOnly()) { pop.hidden ? open() : close(); } else { open(); } });
            // Panah atas/bawah berpindah pilihan
            list.addEventListener('keydown', e => {
                if (!['ArrowDown', 'ArrowUp'].includes(e.key)) return;
                e.preventDefault();
                const items = [...list.children], i = items.indexOf(document.activeElement);
                items[Math.min(items.length - 1, Math.max(0, i + (e.key === 'ArrowDown' ? 1 : -1)))]?.focus();
            });
            showValue();
        });

        document.addEventListener('click', e => pickers.forEach(p => { if (!p.wrap.contains(e.target)) p.close(); }));
        document.addEventListener('keydown', e => { if (e.key === 'Escape') pickers.forEach(p => p.close()); });
    })();

    const nav = document.getElementById('nav'), burger = document.getElementById('burger');
    burger.addEventListener('click', () => nav.classList.toggle('open'));

    // Tutup semua dropdown yang terbuka, kecuali yang memuat elemen `keep` (dropdown induknya tetap terbuka)
    const closeMenus = keep => document.querySelectorAll('.dropdown.open, .has-sub.open')
        .forEach(el => { if (!keep || !el.contains(keep)) el.classList.remove('open'); });

    // Di laptop/PC dropdown cukup muncul saat hover (CSS). Klik hanya dipakai di layar sentuh / HP yang tidak punya hover.
    const touchMode = () => matchMedia('(hover: none), (max-width: 860px)').matches;

    document.querySelectorAll('.dropdown > a, .has-sub > a').forEach(a => a.addEventListener('click', e => {
        e.preventDefault();
        if (!touchMode()) return;
        const item = a.parentElement, open = !item.classList.contains('open');
        closeMenus(item);
        item.classList.toggle('open', open);
    }));

    // Klik di luar menu atau tekan Esc: semua dropdown (dan menu HP) tertutup
    document.addEventListener('click', e => {
        if (!e.target.closest('.dropdown')) closeMenus();
        if (!e.target.closest('#nav, #burger')) nav.classList.remove('open');
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeMenus(); nav.classList.remove('open'); } });
</script>
@stack('scripts')
</body>
</html>
