{{--
    Infinite scroll + pencarian langsung untuk semua daftar (Data Terbaru, daftar dokumen, halaman seksi,
    Kelola Akun, Kelola Jenis Klasifikasi Dokumen, Riwayat Aktivitas). Toolbar-nya: partials/list-toolbar + list-status.
    - Tidak ada tombol halaman: saat penanda di bawah daftar terlihat, `limit` baris berikutnya diambil
      (offset = jumlah yang sudah tampil).
    - Pencarian tanpa tombol Cari: setelah berhenti mengetik 0,5 detik (debounce), daftar dimuat ulang
      tanpa reload halaman. Enter = cari sekarang.
    Server menjawab permintaan ajax dengan JSON { html, count, has_more, total }.

    Pasang penanda: <div class="scroll-status" data-infinite data-more="1|0"
                         data-rows="#tbody" data-limit="#selectLimit" data-hint="#teks"
                         data-shown="#angkaTampil" data-total="#angkaTotal" data-info="#infoMenampilkan"
                         data-search="#inputCari" data-done="Teks jika sudah habis" data-empty="Teks jika tidak ada hasil">
--}}
@once
@push('scripts')
<script>
    document.querySelectorAll('[data-infinite]').forEach(more => {
        const $ = sel => sel ? document.querySelector(sel) : null;
        const rows = $(more.dataset.rows), hint = $(more.dataset.hint), limitSelect = $(more.dataset.limit);
        const shown = $(more.dataset.shown), total = $(more.dataset.total), info = $(more.dataset.info);
        const search = $(more.dataset.search);
        const MORE = 'Scroll untuk memuat lebih banyak', DONE = more.dataset.done, EMPTY = more.dataset.empty || 'Tidak ada data yang cocok.';
        const DEBOUNCE_MS = 500;
        const headers = { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' };

        const state = {
            loaded: rows.children.length,          // jumlah baris yang sudah tampil
            limit: Number(limitSelect.value),      // jumlah yang diambil setiap kali scroll
            hasMore: more.dataset.more === '1',
            loading: false,
            gen: 0,                                // naik setiap pencarian baru; jawaban lama diabaikan
        };
        const setHint = text => { if (hint) hint.textContent = text; };
        // Kabari skrip lain (mis. "pilih banyak") bahwa isi tabel berubah
        const changed = () => rows.dispatchEvent(new CustomEvent('rows:changed', { bubbles: true }));
        const nearBottom = () => more.getBoundingClientRect().top < innerHeight + 200;
        const request = (offset, limit, signal) => {
            const url = new URL(location.href);
            url.searchParams.set('offset', offset);
            url.searchParams.set('limit', limit);
            return fetch(url, { headers, signal }).then(r => { if (!r.ok) throw new Error(r.status); return r.json(); });
        };

        // Ambil `count` baris mulai dari data ke-(loaded+1); filter/pencarian ikut dari URL
        const fetchRows = async count => {
            if (state.loading || !state.hasMore || count <= 0) return;
            const gen = state.gen;
            state.loading = true;
            setHint('Memuat…');
            try {
                const data = await request(state.loaded, count);
                if (gen !== state.gen) return;     // sudah ada pencarian baru
                rows.insertAdjacentHTML('beforeend', data.html);
                changed();
                state.loaded += data.count;
                state.hasMore = data.has_more;
                if (shown) shown.textContent = state.loaded.toLocaleString('id-ID');
                setHint(state.hasMore ? MORE : DONE);
            } catch (e) {
                if (gen === state.gen) setHint('Gagal memuat. Scroll lagi untuk mencoba.');
            } finally {
                if (gen === state.gen) state.loading = false;
            }
            // Layar masih belum penuh (bagian bawah masih terlihat): lanjut muat
            if (gen === state.gen && state.hasMore && nearBottom()) fetchRows(state.limit);
        };

        // Muat ulang dari awal sesuai kata kunci (dipakai pencarian langsung)
        let controller = null;
        const reload = async () => {
            controller?.abort();                   // batalkan pencarian sebelumnya yang belum selesai
            controller = new AbortController();
            const gen = ++state.gen;
            const url = new URL(location.href);
            const q = search.value.trim();
            q ? url.searchParams.set('q', q) : url.searchParams.delete('q');
            history.replaceState(null, '', url);   // alamat ikut berubah, jadi bisa di-refresh/dibagikan
            state.loading = true;
            setHint('Mencari…');
            more.classList.add('searching');
            try {
                const data = await request(0, state.limit, controller.signal);
                if (gen !== state.gen) return;
                rows.innerHTML = data.html;
                changed();
                state.loaded = data.count;
                state.hasMore = data.has_more;
                if (shown) shown.textContent = state.loaded.toLocaleString('id-ID');
                if (total) total.textContent = Number(data.total).toLocaleString('id-ID');
                if (info) info.hidden = data.total === 0;
                setHint(data.total === 0 ? EMPTY : (state.hasMore ? MORE : DONE));
            } catch (e) {
                if (e.name === 'AbortError' || gen !== state.gen) return;
                setHint('Gagal memuat. Coba ketik ulang.');
            } finally {
                if (gen === state.gen) { state.loading = false; more.classList.remove('searching'); }
            }
            if (gen === state.gen && state.hasMore && nearBottom()) fetchRows(state.limit);
        };

        if (search) {
            let timer;
            search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(reload, DEBOUNCE_MS); });
            // Enter: cari sekarang tanpa menunggu (dan jangan kirim form / reload halaman)
            search.addEventListener('keydown', e => {
                if (e.key !== 'Enter') return;
                e.preventDefault();
                clearTimeout(timer);
                reload();
            });
        }

        // Ganti limit tanpa memuat ulang halaman:
        // - yang tampil sudah >= limit baru  : tidak ambil apa-apa (data yang tampil tetap)
        // - yang tampil masih < limit baru   : ambil kekurangannya saja sampai genap limit baru
        limitSelect.addEventListener('change', () => {
            state.limit = Number(limitSelect.value);
            const url = new URL(location.href);
            url.searchParams.set('limit', state.limit);
            history.replaceState(null, '', url);
            if (state.loaded < state.limit) fetchRows(state.limit - state.loaded);
        });

        // Scroll mendekati bawah (200px sebelum ujung): ambil `limit` baris berikutnya
        new IntersectionObserver(entries => {
            if (entries[0].isIntersecting) fetchRows(state.limit);
        }, { rootMargin: '200px' }).observe(more);
    });
</script>
@endpush
@endonce
