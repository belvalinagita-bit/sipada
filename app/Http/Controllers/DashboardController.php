<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use Concerns\LoadsInChunks;

    public function index(Request $request)
    {
        // Tahun boleh apa saja dalam rentang penuh (mis. diklik dari diagram walau kosong).
        // Pilihan di pemilih tahun tetap pendek (ikut data), ditambah tahun yang sedang dibuka jika di luar itu.
        $year = (int) $request->query('tahun', now()->year);
        $year = in_array($year, Document::allYearOptions(), true) ? $year : now()->year;
        $years = Document::pickerYears(Document::yearOptions(), $year);

        // Jumlah per seksi diambil dari rekap per tahun yang di-cache (tidak menghitung ulang jutaan baris)
        $counts = Document::unitCountsForYear($year);
        $units = Unit::orderBy('sort')->get()
            ->each(fn ($u) => $u->documents_count = $counts[$u->id] ?? 0);

        [$recent, $recentMore] = Document::recentSlice();

        // Diagram per tahun, ditumpuk per bidang, dalam rentang ?dari=&sampai= (default 10 tahun ke belakang dari tahun depan)
        [$from, $to] = Document::trendRange($request->query('dari'), $request->query('sampai'));
        $rangeQuery = $request->hasAny(['dari', 'sampai']) ? ['dari' => $from, 'sampai' => $to] : [];
        $trend = Document::yearlyTrend(null, $from, $to);
        $trendUrls = collect($trend['years'])->mapWithKeys(fn ($y) => [$y => route('dashboard', ['tahun' => $y] + $rangeQuery)]);

        // Panel "Riwayat Aktivitas" (khusus Superadmin, sama seperti halaman Riwayat): 6 terbaru
        $activity = $activityMore = $activityExisting = null;
        if ($request->user()->isSuperadmin()) {
            $rows = ActivityLog::with('user')->latest()->latest('id')->take(self::ACTIVITY_PANEL + 1)->get();
            $activity = $rows->take(self::ACTIVITY_PANEL);
            $activityMore = $rows->count() > self::ACTIVITY_PANEL;
            $activityExisting = ActivityLog::existingDocuments($activity);
        }

        return view('dashboard', [
            'activity'         => $activity,
            'activityMore'     => $activityMore,
            'activityExisting' => $activityExisting,
            'units'     => $units,
            'year'      => $year,
            'total'     => $units->sum('documents_count'),
            'recent'    => $recent,
            'recentMore' => $recentMore,
            'years'     => $years,
            'trend'      => $trend,
            'trendUrls'  => $trendUrls,
            'range'      => [$from, $to],
            'rangeQuery' => $rangeQuery,
        ]);
    }

    /** Jumlah riwayat di panel "Riwayat Aktivitas" dashboard. */
    public const ACTIVITY_PANEL = 6;

    /** Pilihan jumlah data yang dimuat setiap kali scroll (sama dengan Riwayat Aktivitas). */
    public const LIMITS = [10, 25, 50, 100];

    /**
     * Halaman "Data Terbaru": semua dokumen urut upload terbaru (dibuka dari tombol "Tampilkan lebih banyak").
     * Filter ?bidang= dan pencarian judul ?q=. Data dimuat bertahap saat di-scroll, seperti Riwayat Aktivitas.
     */
    public function recent(Request $request)
    {
        // Setiap filter bisa lebih dari satu nilai; nilai yang tidak valid diabaikan (kosong = semua)
        $years = Document::yearOptions();
        $users = User::orderBy('name')->get(['id', 'name']);
        $filters = array_filter([
            'bidang' => $this->picked($request, 'bidang', array_keys(Unit::BIDANG)),
            'tipe'   => $this->picked($request, 'tipe', array_keys(Document::KINDS)),
            'tahun'  => array_map('intval', $this->picked($request, 'tahun', $years)),
            'user'   => array_map('intval', $this->picked($request, 'user', $users->pluck('id')->all())),
            'q'      => trim((string) $request->q) ?: null,
        ]);

        // Potongan berikutnya untuk infinite scroll: mulai dari data ke-(offset+1), sebanyak limit (maks. 100)
        if ($request->ajax()) {
            $limit = min(100, max(1, (int) $request->limit));
            $offset = max(0, (int) $request->offset);
            [$docs, $hasMore] = Document::recentSlice($filters, $offset, $limit);

            return response()->json([
                'html'     => view('documents._recent-rows', ['docs' => $docs])->render(),
                'count'    => $docs->count(),
                'has_more' => $hasMore,
                // Muatan pertama (pencarian baru): kirim juga jumlah total untuk "Menampilkan X dari Y"
                'total'    => $offset === 0 ? Document::recentCount($filters) : null,
            ]);
        }

        $limit = in_array((int) $request->limit, self::LIMITS, true) ? (int) $request->limit : 25;
        [$docs, $hasMore] = Document::recentSlice($filters, 0, $limit);

        return view('documents.recent', [
            'docs'    => $docs,
            'hasMore' => $hasMore,
            'total'   => Document::recentCount($filters),
            'filters' => $filters,
            'years'   => $years,
            'users'   => $users,
            'limit'   => $limit,
            'limits'  => self::LIMITS,
        ]);
    }
}
