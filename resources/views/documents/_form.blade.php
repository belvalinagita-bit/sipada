{{-- Form bersama untuk Tambah dan Edit dokumen. Butuh: $document, $units, $classesByUnit, $years --}}
@php
    $editing = $document->exists;
@endphp

@if ($errors->any())
    <div class="alert alert-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="form-grid">
    <label class="field">
        <span>Seksi</span>
        <select name="unit_id" id="unitSelect" required>
            @foreach ($units as $u)
                <option value="{{ $u->id }}" @selected(old('unit_id', $document->unit_id) == $u->id)>
                    {{ $u->bidangLabel() }} — {{ $u->name }}
                </option>
            @endforeach
        </select>
    </label>

    <label class="field">
        <span>Jenis Klasifikasi Dokumen</span>
        <select name="classification_id" id="classSelect" required
                data-selected="{{ old('classification_id', $document->classification_id) }}"></select>    </label>

    <label class="field full">
        <span>Judul</span>
        <input type="text" name="title" value="{{ old('title', $document->title) }}" placeholder="Contoh: SOP Pelayanan Terminal" required maxlength="255">
    </label>

    <label class="field">
        <span>Type File</span>
        <select name="type" id="type">
            <option value="file" @selected(old('type', $document->type ?? 'file') === 'file')>FILE</option>
            <option value="url" @selected(old('type', $document->type) === 'url')>URL</option>
        </select>
    </label>

    <label class="field">
        <span>Tahun</span>
        <select name="year" required data-yearpicker>
            @foreach ($years as $y)
                <option value="{{ $y }}" @selected(old('year', $document->year) == $y)>{{ $y }}</option>
            @endforeach
        </select>
    </label>

    <label class="field full" id="fileField">
        <span>
            File <small class="muted">(PDF, Word, Excel, PowerPoint, JPG/PNG — maks. {{ \App\Models\Document::MAX_UPLOAD_MB }} MB)</small>
            @if ($editing && $document->type === 'file' && $document->file_name)
                <br><small class="muted">File sekarang: <strong>{{ $document->file_name }}</strong>. Kosongkan jika tidak ingin mengganti.</small>
            @endif
        </span>
        <input type="file" name="file" id="fileInput" class="file-input"
               accept="{{ collect(\App\Models\Document::UPLOAD_EXTENSIONS)->map(fn ($e) => '.' . $e)->implode(',') }}"
               data-max-bytes="{{ \App\Models\Document::MAX_UPLOAD_MB * 1024 * 1024 }}">
        <div class="dropzone" id="dropzone"><strong>Pilih file</strong> atau seret ke sini<br><small id="fileName">Belum ada file dipilih</small></div>
        <small class="file-hint" id="fileHint">
            @include('partials.icon', ['name' => 'triangle-alert'])
            <span>Ukuran file maksimal <strong>{{ \App\Models\Document::MAX_UPLOAD_MB }} MB</strong>. File yang lebih besar akan langsung ditolak.</span>
        </small>
    </label>

    {{--
        Pratinjau file: PDF & gambar tampil langsung, tipe lain berupa info file.
        - File baru yang dipilih: dibaca dari komputer (belum dikirim ke server).
        - Saat Edit: file yang sekarang tampil lebih dulu; memilih file baru menggantinya, "Batal pilih" kembali ke file sekarang.
    --}}
    @php
        $currentFile = null;
        if ($editing && $document->type === 'file' && $document->file_path) {
            try {
                $size = \Illuminate\Support\Facades\Storage::disk('local')->size($document->file_path);
            } catch (\Throwable) {
                $size = null;   // file fisik tidak ditemukan: tetap tampilkan info tanpa ukuran
            }
            $currentFile = [
                'name' => $document->file_name ?: basename($document->file_path),
                'ext'  => strtolower(pathinfo($document->file_path, PATHINFO_EXTENSION)),
                'size' => $size,
                'url'  => route('documents.file', $document),
                'download' => route('documents.download', $document),
            ];
        }
    @endphp
    <div class="file-preview full" id="filePreview" hidden data-current='@json($currentFile)'>
        <div class="fp-head">
            <span class="fp-icon" id="fpIcon">@include('partials.icon', ['name' => 'file-text'])</span>
            <span class="fp-info"><strong id="fpName"></strong><small id="fpMeta"></small></span>
            <span class="fp-badge" id="fpBadge"></span>
            <button type="button" class="btn btn-ghost btn-sm" id="fpRemove">@include('partials.icon', ['name' => 'x']) Batal pilih</button>
        </div>
        <div class="fp-body" id="fpBody"></div>
    </div>

    <label class="field full" id="urlField" hidden>
        <span>URL Dokumen <small class="muted">(hanya alamat link yang disimpan, file tetap di situs asal)</small></span>
        <input type="url" name="url" value="{{ old('url', $document->url) }}" placeholder="https://…" maxlength="500">
    </label>
</div>

@push('scripts')
<script>
    // Jenis klasifikasi dokumen mengikuti seksi yang dipilih
    const classesByUnit = @json($classesByUnit);
    const unitSelect = document.getElementById('unitSelect'), classSelect = document.getElementById('classSelect');
    const fillClasses = () => {
        const keep = classSelect.value || classSelect.dataset.selected;
        classSelect.innerHTML = '<option value="">— Pilih jenis —</option>';
        (classesByUnit[unitSelect.value] || []).forEach(c => {
            const o = new Option(c.name, c.id);
            o.selected = String(c.id) === String(keep);
            classSelect.add(o);
        });
    };
    unitSelect.addEventListener('change', () => { classSelect.value = ''; classSelect.dataset.selected = ''; fillClasses(); });
    fillClasses();

    const type = document.getElementById('type'), fileField = document.getElementById('fileField'), urlField = document.getElementById('urlField');
    const input = document.getElementById('fileInput'), dz = document.getElementById('dropzone'), name = document.getElementById('fileName');
    const hint = document.getElementById('fileHint'), hintText = hint.querySelector('span').innerHTML;
    const maxBytes = Number(input.dataset.maxBytes), allowed = input.accept.split(',');
    // Ukuran file: di bawah 1 MB dalam KB (mis. 84 KB), selebihnya MB (mis. 2,3 MB)
    const mb = b => b < 1024 * 1024
        ? Math.max(1, Math.round(b / 1024)).toLocaleString('id-ID') + ' KB'
        : (b / 1024 / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' MB';
    const esc = s => s.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    const reject = msg => {
        input.value = '';   // file dibuang, jadi tidak ikut terkirim ke server
        name.textContent = 'Belum ada file dipilih';
        dz.classList.add('invalid');
        hint.classList.add('invalid');
        hint.querySelector('span').innerHTML = msg;
    };

    // Pratinjau: file baru dibaca dari komputer (belum dikirim ke server); saat Edit, file sekarang tampil lebih dulu
    const preview = document.getElementById('filePreview'), fpBody = document.getElementById('fpBody');
    const badge = document.getElementById('fpBadge'), removeBtn = document.getElementById('fpRemove');
    const current = JSON.parse(preview.dataset.current || 'null');   // file sekarang (hanya saat Edit)
    const KINDS = {
        pdf: ['PDF', 'pdf'], doc: ['Word', 'word'], docx: ['Word', 'word'], xls: ['Excel', 'excel'], xlsx: ['Excel', 'excel'],
        ppt: ['PowerPoint', 'ppt'], pptx: ['PowerPoint', 'ppt'], jpg: ['Image', 'image'], jpeg: ['Image', 'image'], png: ['Image', 'image'],
    };
    let objectUrl = null;
    const clearPreview = () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
        fpBody.replaceChildren();
        preview.hidden = true;
    };
    // p = { name, ext, size, url, download?, isNew }
    const renderPreview = p => {
        const [label, kind] = KINDS[p.ext] || ['File', 'other'];
        document.getElementById('fpName').textContent = p.name;
        document.getElementById('fpMeta').textContent = label + (p.size != null ? ' · ' + mb(p.size) : '');
        document.getElementById('fpIcon').className = 'fp-icon kind-' + kind;
        badge.textContent = p.isNew ? 'File baru · belum disimpan' : 'File sekarang';
        badge.className = 'fp-badge' + (p.isNew ? ' new' : '');
        removeBtn.hidden = !p.isNew;
        fpBody.replaceChildren();
        if (kind === 'pdf') {
            const frame = document.createElement('iframe');
            frame.src = p.url;
            frame.title = 'Pratinjau ' + p.name;
            fpBody.append(frame);
        } else if (kind === 'image') {
            const img = document.createElement('img');
            img.src = p.url;
            img.alt = 'Pratinjau ' + p.name;
            fpBody.append(img);
        } else {
            const msg = document.createElement('p');
            msg.className = 'fp-none';
            msg.textContent = 'Pratinjau tidak tersedia untuk file ' + label + '. '
                + (p.isNew ? 'Setelah disimpan, file bisa diunduh dari halaman dokumen.' : 'Silakan unduh untuk membukanya.');
            if (p.download) {
                const a = document.createElement('a');
                a.href = p.download;
                a.className = 'link';
                a.textContent = ' Unduh file';
                msg.append(a);
            }
            fpBody.append(msg);
        }
        preview.hidden = false;
    };
    // Tanpa file baru: saat Edit tampilkan file sekarang, saat Tambah sembunyikan
    const showCurrent = () => { clearPreview(); if (current) renderPreview(current); };
    const showNew = f => {
        clearPreview();
        objectUrl = URL.createObjectURL(f);
        renderPreview({ name: f.name, ext: f.name.split('.').pop().toLowerCase(), size: f.size, url: objectUrl, isNew: true });
    };
    removeBtn.addEventListener('click', () => {
        input.value = '';
        input.dispatchEvent(new Event('change'));
    });

    // Dicek di browser begitu file dipilih/diseret: terlalu besar atau tipe salah langsung ditolak, sebelum dikirim
    input.addEventListener('change', () => {
        const f = input.files[0];
        dz.classList.remove('invalid');
        hint.classList.remove('invalid');
        hint.querySelector('span').innerHTML = hintText;
        showCurrent();
        if (!f) { name.textContent = 'Belum ada file dipilih'; return; }
        if (!allowed.includes('.' + f.name.split('.').pop().toLowerCase())) {
            return reject('<strong>' + esc(f.name) + '</strong> ditolak: tipe file harus PDF, Word, Excel, PowerPoint, JPG, atau PNG.');
        }
        if (f.size > maxBytes) {
            return reject('<strong>' + esc(f.name) + '</strong> ditolak: ukurannya ' + mb(f.size) + ', maksimal ' + mb(maxBytes) + '.');
        }
        name.textContent = f.name + ' (' + mb(f.size) + ')';
        showNew(f);
    });

    // Tipe FILE/LINK: tampilkan kolom yang sesuai; pratinjau hanya untuk tipe FILE
    const sync = () => {
        const isFile = type.value === 'file';
        fileField.hidden = !isFile;
        urlField.hidden = isFile;
        if (!isFile) preview.hidden = true;
        else if (input.files[0]) preview.hidden = false;
        else showCurrent();
    };
    type.addEventListener('change', sync);
    sync();
    // Pengaman terakhir saat tombol Simpan ditekan
    input.form.addEventListener('submit', e => {
        if (input.files[0] && input.files[0].size > maxBytes) { e.preventDefault(); input.dispatchEvent(new Event('change')); }
    });
    ['dragover', 'dragenter'].forEach(e => dz.addEventListener(e, ev => { ev.preventDefault(); dz.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(e => dz.addEventListener(e, () => dz.classList.remove('over')));
    dz.addEventListener('drop', ev => { ev.preventDefault(); input.files = ev.dataTransfer.files; input.dispatchEvent(new Event('change')); });
</script>
@endpush
