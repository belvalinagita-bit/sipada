<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Classification;
use App\Models\Document;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    /** Disk privat (storage/app/private): file tidak bisa diakses langsung lewat URL publik. */
    private const DISK = 'local';


    /** Label kolom untuk catatan riwayat edit. */
    private const FIELD_LABELS = [
        'title' => 'judul', 'unit_id' => 'seksi', 'classification_id' => 'jenis klasifikasi dokumen',
        'year' => 'tahun', 'type' => 'tipe', 'file_path' => 'file', 'url' => 'link',
    ];

    public function create(Request $request)
    {
        $options = $this->formOptions($request->user());
        abort_if($options['units']->isEmpty(), 403, 'Anda tidak memiliki akses untuk menambah data.');

        $unit = $options['units']->firstWhere('slug', $request->query('unit'));
        $class = $unit && $request->query('jenis')
            ? $unit->classifications()->where('slug', $request->query('jenis'))->first()
            : null;

        return view('documents.create', $options + [
            'document'      => new Document([
                'unit_id' => $unit?->id,
                'classification_id' => $class?->id,
                'year' => (int) $request->query('tahun', now()->year),
                'type' => 'file',
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $unit = Unit::findOrFail($data['unit_id']);
        abort_unless($request->user()->canManage($unit), 403);

        $payload = [
            'unit_id' => $unit->id,
            'classification_id' => $data['classification_id'],
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'type' => $data['type'],
            'year' => $data['year'],
        ];

        if ($data['type'] === 'file') {
            $file = $request->file('file');
            $payload['file_path'] = $file->store(Document::storageDir($data['year'], $unit), self::DISK);
            $payload['file_name'] = $file->getClientOriginalName();
        } else {
            $payload['url'] = $data['url'];
        }

        $doc = Document::create($payload);
        ActivityLog::record('upload', $doc);

        return redirect()
            ->route('units.classification', [$unit, $doc->year, $doc->classification])
            ->with('success', 'Data berhasil ditambahkan.');
    }

    public function show(Document $document)
    {
        $document->load(['unit', 'classification', 'user']);
        return view('documents.show', compact('document'));
    }

    public function edit(Request $request, Document $document)
    {
        abort_unless($request->user()->canManage($document->unit), 403);

        return view('documents.edit', $this->formOptions($request->user(), $document) + compact('document'));
    }

    public function update(Request $request, Document $document)
    {
        abort_unless($request->user()->canManage($document->unit), 403);

        $data = $this->validated($request, $document);

        $unit = Unit::findOrFail($data['unit_id']);
        abort_unless($request->user()->canManage($unit), 403);

        $oldPath = $document->file_path;

        $document->fill([
            'unit_id' => $unit->id,
            'classification_id' => $data['classification_id'],
            'title' => $data['title'],
            'year' => $data['year'],
            'type' => $data['type'],
        ]);

        if ($data['type'] === 'url') {
            $document->fill(['url' => $data['url'], 'file_path' => null, 'file_name' => null]);
        } else {
            $document->url = null;
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $document->file_path = $file->store(Document::storageDir($data['year'], $unit), self::DISK);
                $document->file_name = $file->getClientOriginalName();
            }
        }

        $changed = collect(array_keys($document->getDirty()))
            ->map(fn ($k) => self::FIELD_LABELS[$k] ?? null)->filter()->unique()->implode(', ');

        // Tahun atau seksi berubah tapi file tidak diganti: pindahkan file ke folder yang sesuai.
        $document->setRelation('unit', $unit);
        $target = $document->expectedFilePath();
        if ($target && $document->file_path !== $target && Storage::disk(self::DISK)->exists($document->file_path)) {
            Storage::disk(self::DISK)->move($document->file_path, $target);
            $document->file_path = $target;
        }

        $document->save();

        // File lama dihapus jika diganti file baru atau dokumen diubah menjadi link (bukan jika hanya dipindah folder).
        if ($oldPath && $oldPath !== $document->file_path && Storage::disk(self::DISK)->exists($oldPath)) {
            Storage::disk(self::DISK)->delete($oldPath);
        }

        if ($changed !== '') {
            ActivityLog::record('edit', $document->fresh(), 'mengubah ' . $changed);
        }

        return redirect()->route('documents.show', $document)->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(Request $request, Document $document)
    {
        abort_unless($request->user()->canManage($document->unit), 403);

        ActivityLog::record('hapus', $document);

        if ($document->file_path) {
            Storage::disk(self::DISK)->delete($document->file_path);
        }
        $unit = $document->unit;
        $class = $document->classification;
        $year = $document->year;
        $document->delete();

        return redirect()->route('units.classification', [$unit, $year, $class])->with('success', 'Data berhasil dihapus.');
    }

    /**
     * Hapus banyak dokumen sekaligus lewat satu endpoint (bukan perulangan request/query per dokumen):
     * 1 query ambil data, 1 insert riwayat, 1 delete dokumen, lalu file-nya dihapus dari disk.
     * Hak akses dicek di query: dokumen di luar seksi yang boleh dikelola pengguna ini dilewati.
     */
    public function destroyMany(Request $request)
    {
        $data = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ], ['ids.required' => 'Pilih minimal satu dokumen.']);

        $ids = array_values(array_unique($data['ids']));
        $user = $request->user();

        $docs = Document::with(['unit', 'classification'])
            ->whereIn('id', $ids)
            ->when(! $user->isSuperadmin(), fn ($q) => $user->role === 'admin'
                ? $q->whereIn('unit_id', Unit::where('bidang', $user->bidang)->select('id'))
                : $q->whereRaw('1 = 0'))
            ->get();

        if ($docs->isNotEmpty()) {
            DB::transaction(function () use ($docs) {
                ActivityLog::recordMany('hapus', $docs);
                Document::whereIn('id', $docs->pluck('id'))->delete();
            });
            Storage::disk(self::DISK)->delete($docs->pluck('file_path')->filter()->values()->all());
            Document::flushStatsCache();   // hapus massal tidak memicu event model, jadi rekap di-reset manual
        }

        $message = $docs->count() . ' dokumen dihapus.';
        if (($skipped = count($ids) - $docs->count()) > 0) {
            $message .= ' ' . $skipped . ' dilewati karena tidak ditemukan atau bukan bidang Anda.';
        }

        return back()->with('success', $message);
    }

    /** Tampilkan file di browser (untuk pratinjau dan print PDF/gambar). */
    public function file(Document $document)
    {
        abort_unless($this->fileExists($document), 404, 'File tidak ditemukan.');

        return Storage::disk(self::DISK)->response($document->file_path, $document->file_name);
    }

    public function download(Document $document)
    {
        abort_unless($this->fileExists($document), 404, 'File tidak ditemukan.');

        return Storage::disk(self::DISK)->download($document->file_path, $document->file_name);
    }

    private function fileExists(Document $document): bool
    {
        return $document->type === 'file'
            && $document->file_path
            && Storage::disk(self::DISK)->exists($document->file_path);
    }

    /**
     * Pilihan untuk form tambah/edit: seksi yang boleh dikelola user dan jenis klasifikasi dokumen aktif per seksi.
     * Saat edit, jenis klasifikasi dokumen dokumen tetap muncul walaupun sudah dinonaktifkan.
     */
    private function formOptions(User $user, ?Document $document = null): array
    {
        $units = Unit::orderBy('sort')->get()->filter(fn ($u) => $user->canManage($u))->values();

        $classesByUnit = Classification::whereIn('unit_id', $units->pluck('id'))
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $document?->classification_id ?? 0))
            ->orderBy('sort')->orderBy('name')
            ->get(['id', 'unit_id', 'name'])
            ->groupBy('unit_id')
            ->map(fn ($list) => $list->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values());

        return [
            'units'         => $units,
            'classesByUnit' => $classesByUnit,
            'years'         => Document::allYearOptions(),
        ];
    }

    private function validated(Request $request, ?Document $document = null): array
    {
        $years = Document::allYearOptions();
        // Saat edit dokumen yang sudah punya file, file baru boleh dikosongkan (file lama dipakai).
        $keepsFile = $document && $document->type === 'file' && $document->file_path;

        return $request->validate([
            'unit_id'           => 'required|exists:units,id',
            'classification_id' => [
                'required',
                Rule::exists('classifications', 'id')->where(fn ($q) => $q
                    ->where('unit_id', $request->integer('unit_id'))
                    ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $document?->classification_id ?? 0))),
            ],
            'title'             => 'required|string|max:255',
            'type'              => ['required', Rule::in(['file', 'url'])],
            'file'              => [$keepsFile ? 'nullable' : 'required_if:type,file', 'nullable', 'file', 'max:' . Document::MAX_UPLOAD_MB * 1024, 'mimes:' . implode(',', Document::UPLOAD_EXTENSIONS)],
            'url'               => 'required_if:type,url|nullable|url|max:500',
            'year'              => ['required', 'integer', 'between:' . min($years) . ',' . max($years)],
        ], [
            'classification_id.required' => 'Jenis klasifikasi dokumen wajib dipilih.',
            'classification_id.exists'   => 'Jenis klasifikasi dokumen tidak sesuai dengan seksi yang dipilih.',
            'file.required_if'           => 'Silakan pilih file yang akan diunggah.',
            'url.required_if'            => 'URL wajib diisi.',
            'file.max'                   => 'Ukuran file maksimal ' . Document::MAX_UPLOAD_MB . ' MB.',
            'file.mimes'                 => 'Tipe file harus PDF, Word, Excel, PowerPoint, JPG, atau PNG.',
            'year.between'               => 'Tahun harus antara ' . min($years) . ' dan ' . max($years) . '.',
        ]);
    }
}
