<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Concerns\LoadsInChunks;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DashboardController;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

/**
 * Riwayat upload, edit, dan hapus dokumen (khusus Superadmin).
 * Tanpa tombol halaman: data dimuat bertahap saat di-scroll (infinite scroll), pencarian ?q=, filter ?aksi[]= (bisa lebih dari satu).
 */
class ActivityLogController extends Controller
{
    use LoadsInChunks;

    public function index(Request $request)
    {
        $q = trim((string) $request->q);
        $aksi = $this->picked($request, 'aksi', array_keys(ActivityLog::ACTIONS));

        $query = ActivityLog::with('user')
            ->when($aksi, fn ($w) => $w->whereIn('action', $aksi))
            ->when($q !== '', fn ($w) => $w->where('description', 'like', $this->like($q)))
            ->latest()->latest('id');

        if ($request->ajax()) {
            return $this->chunkResponse($request, $query,
                fn ($logs) => view('manage.activity._rows', ['logs' => $logs, 'existing' => $this->existing($logs)])->render());
        }

        $limit = $this->firstLimit($request);
        [$logs, $hasMore] = $this->chunk($query, 0, $limit);

        return view('manage.activity.index', [
            'logs'     => $logs,
            'existing' => $this->existing($logs),
            'hasMore'  => $hasMore,
            'total'    => $this->chunkTotal($query),
            'q'        => $q,
            'aksi'     => $aksi,
            'limit'    => $limit,
            'limits'   => DashboardController::LIMITS,
        ]);
    }

    /** Dokumen yang masih ada bisa diklik dari riwayat. */
    private function existing($logs)
    {
        return ActivityLog::existingDocuments($logs);
    }
}
