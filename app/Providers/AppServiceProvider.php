<?php

namespace App\Providers;

use App\Models\Document;
use App\Models\Unit;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Pagination memakai tampilan sendiri (project ini tidak memakai Tailwind)
        Paginator::defaultView('partials.pagination');

        // Waktu relatif berbahasa Indonesia, mis. "15 menit yang lalu"
        Carbon::setLocale('id');

        // Slug jenis klasifikasi dokumen hanya unik per seksi, jadi dicari di dalam seksi pada URL yang sama.
        Route::bind('classification', function (string $value, $route) {
            $unit = $route->parameter('unit');
            $unit = $unit instanceof Unit ? $unit : Unit::where('slug', $unit)->firstOrFail();

            return $unit->classifications()->where('slug', $value)->firstOrFail();
        });

        // Data menu navigasi (bidang -> unit -> tahun) tersedia di layout
        View::composer('layouts.app', function ($view) {
            $ready = Schema::hasTable('units') && Schema::hasTable('documents');
            $view->with('navGroups', $ready ? Unit::orderBy('sort')->get()->groupBy('bidang') : collect())
                 // Tahun yang punya dokumen, per seksi (submenu tahun hanya menampilkan tahun berisi data)
                 ->with('navUnitYears', $ready ? Document::unitYears() : []);
        });
    }
}
