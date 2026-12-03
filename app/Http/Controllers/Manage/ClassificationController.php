<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Concerns\LoadsInChunks;
use App\Http\Controllers\Controller;
use App\Models\Classification;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Kelola jenis klasifikasi dokumen per seksi (khusus Superadmin). */
class ClassificationController extends Controller
{
    use LoadsInChunks;

    /** Pilihan filter status. */
    public const STATUSES = ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'];

    /** Daftar per seksi (?seksi=): cari nama ?q=, filter ?status=, infinite scroll. */
    public function index(Request $request)
    {
        $units = Unit::orderBy('sort')->get();
        $unit = $units->firstWhere('slug', $request->query('seksi')) ?? $units->first();
        $q = trim((string) $request->q);
        $status = $this->picked($request, 'status', array_keys(self::STATUSES));   // bisa lebih dari satu; kosong = semua

        if (! $unit) {
            return view('manage.classifications.index', compact('units', 'unit', 'q', 'status'));
        }

        $query = $unit->classifications()->withCount('documents')
            ->when($q !== '', fn ($w) => $w->where('name', 'like', $this->like($q)))
            ->when($status, fn ($w) => $w->whereIn('is_active', array_map(fn ($s) => $s === 'aktif', $status)))
            ->orderBy('id');

        $render = fn ($classifications) => view('manage.classifications._rows', ['classifications' => $classifications, 'unit' => $unit])->render();
        if ($request->ajax()) {
            return $this->chunkResponse($request, $query, $render);
        }

        $limit = $this->firstLimit($request);
        [$classifications, $hasMore] = $this->chunk($query, 0, $limit);

        return view('manage.classifications.index', [
            'units'           => $units,
            'unit'            => $unit,
            'classifications' => $classifications,
            'hasMore'         => $hasMore,
            'total'           => $this->chunkTotal($query),
            'q'               => $q,
            'status'          => $status,
            'limit'           => $limit,
            'limits'          => \App\Http\Controllers\DashboardController::LIMITS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'unit_id' => 'required|exists:units,id',
            'name'    => 'required|string|max:150',
        ], ['name.required' => 'Nama jenis klasifikasi dokumen wajib diisi.']);

        $unit = Unit::findOrFail($data['unit_id']);

        if ($error = $this->duplicateError($unit, $data['name'])) {
            return back()->withErrors(['name' => $error])->withInput();
        }

        $unit->classifications()->create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'sort' => (int) $unit->classifications()->max('sort') + 1,
            'is_active' => true,
        ]);

        return redirect()->route('manage.classifications.index', ['seksi' => $unit->slug])
            ->with('success', 'Jenis klasifikasi dokumen "' . $data['name'] . '" ditambahkan.');
    }

    public function update(Request $request, Classification $jenis)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'sort' => 'required|integer|min:1|max:999',
        ], ['name.required' => 'Nama jenis klasifikasi dokumen wajib diisi.']);

        if ($error = $this->duplicateError($jenis->unit, $data['name'], $jenis)) {
            return back()->withErrors(['name' => $error]);
        }

        $jenis->update($data + [
            'slug' => Str::slug($data['name']),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('manage.classifications.index', ['seksi' => $jenis->unit->slug])
            ->with('success', 'Jenis klasifikasi dokumen "' . $jenis->name . '" diperbarui.');
    }

    /** Tombol hapus tampil di semua baris, tetapi jenis yang sudah dipakai minimal 1 dokumen ditolak. */
    public function destroy(Classification $jenis)
    {
        if ($count = $jenis->documents()->count()) {
            return back()->withErrors(['name' => 'Jenis klasifikasi dokumen "' . $jenis->name . '" tidak bisa dihapus karena sudah dipakai '
                . $count . ' dokumen. Nonaktifkan saja jika tidak dipakai lagi.']);
        }

        $jenis->delete();

        return redirect()->route('manage.classifications.index', ['seksi' => $jenis->unit->slug])
            ->with('success', 'Jenis klasifikasi dokumen "' . $jenis->name . '" dihapus.');
    }

    /**
     * Hapus banyak jenis klasifikasi dokumen sekaligus dalam satu query (bukan perulangan).
     * Jenis yang sudah dipakai minimal 1 dokumen otomatis dilewati.
     */
    public function destroyMany(Request $request)
    {
        $data = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ], ['ids.required' => 'Pilih minimal satu jenis klasifikasi dokumen.']);

        $ids = array_values(array_unique($data['ids']));

        $used = Classification::whereIn('id', $ids)->has('documents')->pluck('name');
        $deleted = Classification::whereIn('id', $ids)->whereDoesntHave('documents')->delete();

        if ($deleted === 0 && $used->isNotEmpty()) {
            return back()->withErrors(['name' => 'Tidak ada yang dihapus: semua yang dipilih sudah dipakai dokumen ('
                . $used->implode(', ') . '). Nonaktifkan saja jika tidak dipakai lagi.']);
        }

        $message = $deleted . ' jenis klasifikasi dokumen dihapus.';
        if ($used->isNotEmpty()) {
            $message .= ' ' . $used->count() . ' dilewati karena sudah dipakai dokumen: ' . $used->implode(', ') . '.';
        }

        return back()->with('success', $message);
    }

    private function duplicateError(Unit $unit, string $name, ?Classification $except = null): ?string
    {
        $slug = Str::slug($name);
        if ($slug === '') {
            return 'Nama jenis klasifikasi dokumen harus mengandung huruf atau angka.';
        }

        $exists = $unit->classifications()->where('slug', $slug)
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))->exists();

        return $exists ? 'Jenis klasifikasi dokumen dengan nama itu sudah ada di ' . $unit->name . '.' : null;
    }
}
