<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsInChunks;
use App\Models\Classification;
use App\Models\Document;
use App\Models\Unit;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    use LoadsInChunks;

    /** Daftar seksi dalam satu bidang, dengan jumlah dokumen pada tahun tertentu. */
    public function bidang(Request $request, string $bidang, int $year)
    {
        $counts = Document::unitCountsForYear($year);
        $units = Unit::where('bidang', $bidang)->orderBy('sort')->get()
            ->each(fn ($u) => $u->documents_count = $counts[$u->id] ?? 0);

        // Data terbaru khusus seksi di bidang ini (sama seperti dashboard, tanpa filter tahun)
        [$recent, $recentMore] = Document::recentSlice(['bidang' => $bidang]);

        // Diagram per tahun, ditumpuk per seksi di bidang ini, dalam rentang ?dari=&sampai=
        [$from, $to] = Document::trendRange($request->query('dari'), $request->query('sampai'));
        $rangeQuery = $request->hasAny(['dari', 'sampai']) ? ['dari' => $from, 'sampai' => $to] : [];
        $trend = Document::yearlyTrend($bidang, $from, $to);
        $trendUrls = collect($trend['years'])->mapWithKeys(fn ($y) => [$y => route('units.bidang', [$bidang, $y] + $rangeQuery)]);

        return view('units.bidang', [
            'bidang'    => $bidang,
            'label'     => Unit::BIDANG[$bidang],
            'units'     => $units,
            'total'     => $units->sum('documents_count'),
            'recent'    => $recent,
            'recentMore' => $recentMore,
            'year'      => $year,
            // Pemilih tahun: hanya tahun yang punya dokumen di bidang ini (+ tahun yang sedang dibuka)
            'years'     => Document::pickerYears(Document::yearsForUnits($units->pluck('id')), $year),
            'trend'      => $trend,
            'trendUrls'  => $trendUrls,
            'range'      => [$from, $to],
            'rangeQuery' => $rangeQuery,
        ]);
    }

    /** Daftar jenis klasifikasi dokumen milik satu seksi pada satu tahun. Pencarian ?q= + infinite scroll. */
    public function show(Request $request, Unit $unit, int $year)
    {
        $q = trim((string) $request->q);
        // Jenis klasifikasi dokumen nonaktif tetap tampil jika masih punya dokumen, supaya dokumennya tetap bisa dibuka.
        $query = $unit->classifications()
            ->withCount(['documents' => fn ($d) => $d->where('year', $year)])
            ->where(fn ($w) => $w->where('is_active', true)->orWhereHas('documents', fn ($d) => $d->where('year', $year)))
            ->when($q !== '', fn ($w) => $w->where('name', 'like', $this->like($q)))
            ->orderBy('id');

        $render = fn ($classifications, $offset) => view('units._show-rows', [
            'classifications' => $classifications, 'offset' => $offset, 'unit' => $unit, 'year' => $year,
        ])->render();
        if ($request->ajax()) {
            return $this->chunkResponse($request, $query, $render);
        }

        $limit = $this->firstLimit($request);
        [$classifications, $hasMore] = $this->chunk($query, 0, $limit);
        $total = $this->chunkTotal($query);
        $limits = DashboardController::LIMITS;

        // Pemilih tahun: hanya tahun yang punya dokumen di seksi ini (+ tahun yang sedang dibuka)
        $years = Document::pickerYears(Document::yearsForUnits([$unit->id]), $year);

        return view('units.show', compact('unit', 'year', 'classifications', 'years', 'q', 'limit', 'limits', 'hasMore', 'total'));
    }

    /** Daftar dokumen pada satu jenis klasifikasi dokumen. */
    public function classification(Request $request, Unit $unit, int $year, Classification $classification)
    {
        // Pencarian judul ?q=, filter tipe ?tipe= (kunci Document::KINDS) dan infinite scroll, sama seperti "Data Terbaru"
        $q = trim((string) $request->q);
        $tipe = $this->picked($request, 'tipe', array_keys(Document::KINDS));   // bisa lebih dari satu; kosong = semua
        $query = $classification->documents()
            ->where('year', $year)
            ->when($q !== '', fn ($query) => $query->where('title', 'like', $this->like($q)))
            ->when($tipe, fn ($query) => $query->ofKind($tipe))
            ->orderBy('title')
            ->orderBy('id');

        $render = fn ($documents, $offset) => view('units._classification-rows', ['documents' => $documents, 'offset' => $offset, 'unit' => $unit])->render();
        if ($request->ajax()) {
            return $this->chunkResponse($request, $query, $render);
        }

        $limit = $this->firstLimit($request);
        [$documents, $hasMore] = $this->chunk($query, 0, $limit);
        $total = $this->chunkTotal($query);
        $limits = DashboardController::LIMITS;

        // Pemilih tahun: hanya tahun yang punya dokumen di jenis klasifikasi dokumen ini (+ tahun yang sedang dibuka).
        // DISTINCT year cukup melompati index (classification_id, year, title).
        $years = Document::pickerYears(
            $classification->documents()->distinct()->orderByDesc('year')->pluck('year')->map(fn ($y) => (int) $y)->all(),
            $year,
        );

        return view('units.classification', compact(
            'unit', 'year', 'classification', 'documents', 'years', 'q', 'tipe', 'limit', 'limits', 'hasMore', 'total'
        ));
    }
}
