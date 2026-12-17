<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Classification;
use App\Models\Document;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pengujian perbaikan sesuai docs/CATATAN PERBAIKAN SIPADA.md. */
class SipadaTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_new_or_reset_account_can_be_used_right_away(): void
    {
        // Akun bawaan seeder langsung bisa dipakai
        $this->actingAs($this->user('admin.ajt'))->get(route('dashboard'))->assertOk();

        // Akun baru dari Superadmin langsung bisa dipakai, tanpa dipaksa ganti password
        $super = $this->user('dishub');
        $this->actingAs($super)->post(route('manage.users.store'), [
            'name' => 'Admin Baru', 'username' => 'admin.baru', 'akses' => 'ppj',
            'password' => 'dariSuper1',
        ]);
        $baru = $this->user('admin.baru');
        $this->actingAs($baru)->get(route('dashboard'))->assertOk();
        $this->actingAs($baru)->get(route('documents.create'))->assertOk();

        // Ganti password sendiri tetap bisa
        $this->actingAs($baru)->get(route('account.password'))->assertOk()->assertDontSee('Ganti password terlebih dahulu');
        $this->actingAs($baru)->put(route('account.password.update'), [
            'current_password' => 'dariSuper1', 'password' => 'milikSendiri1',
        ])->assertRedirect(route('dashboard'));
        $this->assertTrue(Hash::check('milikSendiri1', $baru->fresh()->password));

        // Direset Superadmin: password baru langsung bisa dipakai
        $this->actingAs($super)->put(route('manage.users.update', $baru), [
            'name' => 'Admin Baru', 'username' => 'admin.baru', 'akses' => 'ppj',
            'password' => 'resetLagi1',
        ]);
        $this->assertTrue(Hash::check('resetLagi1', $baru->fresh()->password));
        $this->actingAs($baru->fresh())->get(route('dashboard'))->assertOk();

        // Daftar akun tidak menampilkan badge "Password awal"
        $this->actingAs($super)->get(route('manage.users.index'))->assertOk()->assertDontSee('Password awal');

        // Edit tanpa mengisi password: password lama tetap
        $this->actingAs($super)->put(route('manage.users.update', $baru), [
            'name' => 'Admin Baru Ganti Nama', 'username' => 'admin.baru', 'akses' => 'ppj',
        ]);
        $this->assertTrue(Hash::check('resetLagi1', $baru->fresh()->password));
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function unit(string $slug): Unit
    {
        return Unit::where('slug', $slug)->firstOrFail();
    }

    private function cls(string $unitSlug, string $name): Classification
    {
        return $this->unit($unitSlug)->classifications()->where('name', $name)->firstOrFail();
    }

    private function upload(User $user, string $unitSlug, string $class, array $extra = [])
    {
        return $this->actingAs($user)->post(route('documents.store'), $extra + [
            'unit_id' => $this->unit($unitSlug)->id,
            'classification_id' => $this->cls($unitSlug, $class)->id,
            'title' => 'Dokumen Uji',
            'type' => 'file',
            'year' => 2026,
            'file' => UploadedFile::fake()->create('uji.pdf', 100, 'application/pdf'),
        ]);
    }

    // A1 + A2
    public function test_four_bidang_and_jenis_data_per_seksi(): void
    {
        $this->assertSame(['ajt', 'mrll', 'ppj', 'sekretariat'], Unit::distinct()->orderBy('bidang')->pluck('bidang')->all());
        $this->assertSame('ajt', $this->unit('seksi-pengujian-kendaraan-bermotor')->bidang);

        $expected = [
            'sub-umum-kepegawaian' => 16, 'sub-perencanaan-keuangan' => 21, 'seksi-angkutan-terminal' => 7,
            'seksi-pengujian-kendaraan-bermotor' => 9, 'seksi-lalu-lintas' => 7, 'seksi-perparkiran' => 7,
            'seksi-prasarana-jalan' => 9, 'seksi-perlengkapan-jalan' => 8,
        ];
        foreach ($expected as $slug => $count) {
            $this->assertSame($count, $this->unit($slug)->classifications()->count(), $slug);
        }

        $this->actingAs($this->user('admin.mrll'))
            ->get(route('units.show', [$this->unit('seksi-perparkiran'), 2026]))
            ->assertOk()->assertSee('Data Jukir')->assertDontSee('Data ASN');
    }

    public function test_admin_ajt_manages_pkb_but_not_other_bidang(): void
    {
        $ajt = $this->user('admin.ajt');

        $this->upload($ajt, 'seksi-pengujian-kendaraan-bermotor', 'SPT')->assertRedirect();
        $this->assertDatabaseHas('documents', ['title' => 'Dokumen Uji', 'unit_id' => $this->unit('seksi-pengujian-kendaraan-bermotor')->id]);

        $this->upload($ajt, 'sub-umum-kepegawaian', 'SOP')->assertForbidden();
    }

    public function test_jenis_data_must_belong_to_selected_seksi(): void
    {
        $this->actingAs($this->user('admin.mrll'))->post(route('documents.store'), [
            'unit_id' => $this->unit('seksi-perparkiran')->id,
            'classification_id' => $this->cls('seksi-lalu-lintas', 'Andalalin')->id,
            'title' => 'Salah jenis', 'type' => 'url', 'url' => 'https://example.com', 'year' => 2026,
        ])->assertSessionHasErrors('classification_id');
    }

    // B1
    public function test_year_pickers_follow_data_and_upload_form_is_wide(): void
    {
        $admin = $this->user('dishub');
        $lalin = $this->unit('seksi-lalu-lintas');
        $now = now()->year;

        // Belum ada dokumen: menu & pemilih tahun hanya tahun ini
        $this->assertSame([$now], Document::yearOptions());
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertSee(route('units.show', [$lalin, $now]), false)
            ->assertDontSee(route('units.show', [$lalin, $now + 1]), false)
            ->assertDontSee(route('units.show', [$lalin, $now - 1]), false);

        // Pemilih tahun halaman seksi: hanya tahun berisi data + tahun yang sedang dibuka
        $this->actingAs($admin)->get(route('units.show', [$lalin, $now]))
            ->assertDontSee('value="' . route('units.show', [$lalin, 2015]) . '"', false);
        $this->actingAs($admin)->get(route('units.show', [$lalin, 2016]))->assertOk()
            ->assertSee('value="' . route('units.show', [$lalin, 2016]) . '"', false);

        // Form upload tetap luas (mulai 2015) supaya arsip lama bisa diinput
        $this->actingAs($admin)->get(route('documents.create'))->assertSee('<option value="2015"', false);
    }

    public function test_old_years_are_in_menu_and_upload_form(): void
    {
        $admin = $this->user('dishub');
        $this->upload($admin, 'seksi-lalu-lintas', 'SOP', ['year' => 2021])->assertRedirect();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertSee(route('units.show', [$this->unit('seksi-lalu-lintas'), 2021]), false);
        $this->actingAs($admin)->get(route('units.show', [$this->unit('seksi-lalu-lintas'), 2021]))
            ->assertOk()->assertSee('SOP');

        // Pilihan tahun di halaman seksi dan halaman daftar dokumen
        $lalin = $this->unit('seksi-lalu-lintas');
        $this->actingAs($admin)->get(route('units.show', [$lalin, 2026]))
            ->assertSee('value="' . route('units.show', [$lalin, 2021]) . '"', false);
        $sop = $this->cls('seksi-lalu-lintas', 'SOP');
        $this->actingAs($admin)->get(route('units.classification', [$lalin, 2026, $sop]))
            ->assertSee('value="' . route('units.classification', [$lalin, 2021, $sop]) . '"', false);

        // Seksi lain yang tidak punya dokumen 2021 tidak menampilkan tahun itu (menu atas & pemilih tahun)
        $parkir = $this->unit('seksi-perparkiran');
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertDontSee(route('units.show', [$parkir, 2021]), false);
        $this->actingAs($admin)->get(route('units.show', [$parkir, 2026]))
            ->assertDontSee('value="' . route('units.show', [$parkir, 2021]) . '"', false);
    }

    // B2 + C1 + E4 (nama pengunggah)
    public function test_edit_button_only_for_owner_and_print_for_pdf(): void
    {
        $this->upload($this->user('admin.ppj'), 'seksi-prasarana-jalan', 'Meterisasi');
        $doc = Document::latest('id')->first();

        $this->actingAs($this->user('admin.ppj'))->get(route('documents.show', $doc))
            ->assertOk()->assertSee('id="editBtn"', false)->assertSee('id="printBtn"', false)->assertSee('Admin PPJ');

        $this->actingAs($this->user('admin.mrll'))->get(route('documents.show', $doc))
            ->assertOk()->assertDontSee('id="editBtn"', false);
        $this->actingAs($this->user('admin.mrll'))->get(route('documents.edit', $doc))->assertForbidden();
    }

    public function test_breadcrumbs_are_clickable_and_bidang_page_works(): void
    {
        $admin = $this->user('dishub');
        $this->upload($admin, 'seksi-pengujian-kendaraan-bermotor', 'SPT', ['title' => 'SPT Uji']);
        $doc = Document::latest('id')->first();
        $unit = $doc->unit;

        // Dashboard / AJT / Seksi 2026 / SPT / SPT Uji (terakhir tidak diklik)
        $this->actingAs($admin)->get(route('documents.show', $doc))->assertOk()->assertSeeInOrder([
            'href="' . route('dashboard') . '"',
            'href="' . route('units.bidang', ['ajt', 2026]) . '"',
            'href="' . route('units.show', [$unit, 2026]) . '"',
            'href="' . route('units.classification', [$unit, 2026, $doc->classification]) . '"',
            '<span aria-current="page">SPT Uji</span>',
        ], false);

        $this->actingAs($admin)->get(route('units.bidang', ['ajt', 2026]))->assertOk()
            ->assertSee('Seksi Angkutan &amp; Terminal', false)->assertSee('Seksi Pengujian Kendaraan Bermotor')
            ->assertSee(route('units.show', [$unit, 2026]), false)
            // Panel grafik + data terbaru, hanya seksi di bidang AJT
            ->assertSee('Komposisi Data per Unit')->assertSee('id="donut"', false)
            ->assertSee('SPT Uji')->assertSee('yang lalu')
            ->assertSee('<span class="legend-name">Seksi Angkutan &amp; Terminal</span>', false)
            ->assertDontSee('<span class="legend-name">Seksi Perparkiran</span>', false);

        $this->actingAs($admin)->get('/bidang/pkb/2026')->assertNotFound();
    }

    public function test_files_stored_per_year_and_seksi_and_moved_on_edit(): void
    {
        $ajt = $this->user('admin.ajt');
        $this->upload($ajt, 'seksi-angkutan-terminal', 'SOP', ['year' => 2025]);
        $doc = Document::latest('id')->first();
        $this->assertStringStartsWith('documents/2025/seksi-angkutan-terminal/', $doc->file_path);

        // Ganti tahun dan seksi tanpa ganti file: file ikut pindah, tidak terhapus
        $this->actingAs($ajt)->put(route('documents.update', $doc), [
            'unit_id' => $this->unit('seksi-pengujian-kendaraan-bermotor')->id,
            'classification_id' => $this->cls('seksi-pengujian-kendaraan-bermotor', 'SOP')->id,
            'title' => $doc->title, 'type' => 'file', 'year' => 2026,
        ])->assertRedirect();

        $moved = $doc->fresh();
        $this->assertSame('documents/2026/seksi-pengujian-kendaraan-bermotor/' . basename($doc->file_path), $moved->file_path);
        Storage::disk('local')->assertExists($moved->file_path);
        Storage::disk('local')->assertMissing($doc->file_path);
    }

    public function test_clear_deletes_only_dummy_and_cleanup_also_deletes_files(): void
    {
        $this->upload($this->user('dishub'), 'seksi-perparkiran', 'SOP');
        $path = Document::first()->file_path;
        $disk = Storage::disk('local');
        $this->assertTrue($disk->exists($path));

        // inject bisa berulang: setiap kali jalan menambah dokumen dummy
        $this->artisan('documents:inject', ['--total' => 30, '--from' => 2018, '--to' => 2020, '--force' => true])->assertSuccessful();
        $this->assertSame(30, Document::whereBetween('year', [2018, 2020])->count(), '--from/--to membatasi tahun.');
        $this->artisan('documents:inject', ['jumlah' => 20, '--force' => true])->assertSuccessful();   // angka langsung = --total
        $this->assertSame(51, Document::count());
        $this->assertSame(0, \App\Console\Commands\InjectDocuments::dummyQuery()
            ->whereNotBetween('year', [Document::ARCHIVE_START, now()->year])->count(), 'Tanpa --from/--to: tahun acak 2015 s/d tahun ini.');

        // --from/--to harus berdua dan tidak terbalik
        $this->artisan('documents:inject', ['--total' => 5, '--from' => 2018, '--force' => true])->assertFailed();
        $this->artisan('documents:inject', ['--total' => 5, '--to' => 2026, '--force' => true])->assertFailed();
        $this->artisan('documents:inject', ['--total' => 5, '--from' => 2026, '--to' => 2018, '--force' => true])->assertFailed();
        $this->assertSame(51, Document::count());
        $this->assertSame(50, \App\Console\Commands\InjectDocuments::dummyQuery()->count());
        $dummyFiles = \App\Console\Commands\InjectDocuments::dummyQuery()->whereNotNull('file_path')->pluck('file_path');
        $this->assertNotEmpty($dummyFiles);
        foreach ($dummyFiles as $file) {
            $this->assertTrue($disk->exists($file), "File dummy {$file} dibuat.");
        }

        // clear hanya menghapus dummy: dokumen asli, filenya, dan riwayat aktivitas tetap
        $this->artisan('documents:clear', ['--force' => true])->assertSuccessful();
        $this->assertSame(1, Document::count());
        $this->assertSame($path, Document::first()->file_path);
        $this->assertSame(1, ActivityLog::count());
        $this->assertTrue($disk->exists($path), 'documents:clear tidak boleh menghapus file dokumen asli.');
        foreach ($dummyFiles as $file) {
            $this->assertFalse($disk->exists($file), "File dummy {$file} ikut terhapus.");
        }
        $this->assertFileExists(public_path('images/dishub.png'), 'File contoh di public/images tidak boleh ikut terhapus.');

        // cleanup juga menghapus seeder data dummy. Di test diarahkan ke file tiruan supaya file asli aman.
        $tmp = storage_path('framework/testing/cleanup-' . uniqid());
        mkdir($tmp . '/Support', 0777, true);
        file_put_contents($tmp . '/DocumentSeeder.php', '<?php');
        file_put_contents($tmp . '/Support/SampleFiles.php', '<?php');
        file_put_contents($tmp . '/documents.json', '[]');
        \App\Console\Commands\CleanupDocuments::$seedPaths = [$tmp . '/DocumentSeeder.php', $tmp . '/Support', $tmp . '/documents.json'];
        try {
            $this->artisan('documents:cleanup', ['--force' => true])->assertSuccessful();
            $this->assertFalse($disk->exists($path), 'documents:cleanup menghapus file juga.');
            $this->assertFalse($disk->exists('documents'), 'Folder documents ikut terhapus.');
            $this->assertFileDoesNotExist($tmp . '/DocumentSeeder.php');
            $this->assertDirectoryDoesNotExist($tmp . '/Support');
            $this->assertFileDoesNotExist($tmp . '/documents.json');
        } finally {
            \App\Console\Commands\CleanupDocuments::$seedPaths = null;
            \Illuminate\Support\Facades\File::deleteDirectory($tmp);
        }
    }

    public function test_organize_command_moves_old_files_and_orphans(): void
    {
        $disk = Storage::disk('local');
        $unit = $this->unit('seksi-perparkiran');
        $disk->put('documents/2026/lama.pdf', 'x');
        $disk->put('documents/2026/yatim.pdf', 'y');
        $doc = Document::create([
            'unit_id' => $unit->id, 'classification_id' => $this->cls('seksi-perparkiran', 'SOP')->id,
            'title' => 'Lama', 'type' => 'file', 'file_path' => 'documents/2026/lama.pdf', 'file_name' => 'lama.pdf', 'year' => 2026,
        ]);

        $this->artisan('documents:organize', ['--dry-run' => true])->assertSuccessful();
        $disk->assertExists('documents/2026/lama.pdf');

        $this->artisan('documents:organize')->assertSuccessful();
        $this->assertSame('documents/2026/seksi-perparkiran/lama.pdf', $doc->fresh()->file_path);
        $disk->assertExists('documents/2026/seksi-perparkiran/lama.pdf');
        $disk->assertExists('documents/orphan/yatim.pdf');
        $disk->assertMissing('documents/2026/yatim.pdf');
    }

    public function test_yearly_trend_chart_per_bidang_and_per_seksi(): void
    {
        $admin = $this->user('dishub');
        $now = now()->year;
        $this->upload($admin, 'seksi-perparkiran', 'SOP', ['year' => $now - 4]);
        $this->upload($admin, 'seksi-angkutan-terminal', 'SOP', ['year' => $now]);
        $this->upload($admin, 'seksi-pengujian-kendaraan-bermotor', 'SPT', ['year' => $now]);

        // Rentang default: 10 tahun yang berakhir di tahun ini (mis. 2017–2026), semua tahun tampil walau kosong
        $this->assertSame([$now - 9, $now], Document::trendRange());
        $this->assertCount(10, Document::yearlyTrend()['years']);
        // Rentang terbalik ditukar, di luar batas dipangkas
        $this->assertSame([$now - 4, $now], Document::trendRange($now, $now - 4));
        $this->assertSame([min(Document::allYearOptions()), $now], Document::trendRange(1900, $now));

        // Dashboard: per bidang, tahun kosong di tengah tetap ada (nilai 0)
        $t = Document::yearlyTrend(null, $now - 4, $now);
        $this->assertSame(range($now - 4, $now), $t['years']);
        $this->assertSame([1, 0, 0, 0, 2], $t['totals']);
        $this->assertSame(3, $t['total']);
        $ajt = collect($t['series'])->firstWhere('label', 'AJT');
        $this->assertSame([0, 0, 0, 0, 2], $ajt['data']);

        // Klik tahun kosong di diagram (di luar daftar pendek dashboard) tetap membuka tahun itu
        $old = min(Document::allYearOptions());
        $this->actingAs($admin)->get(route('dashboard', ['tahun' => $old]))->assertOk()
            ->assertSee('tahun ' . $old)->assertSee('<option value="' . $old . '" selected', false);

        // Rentang yang tidak mencakup dokumen 4 tahun lalu: total hanya dari rentang itu
        $this->assertSame(2, Document::yearlyTrend(null, $now - 1, $now)['total']);

        // Halaman: pilihan rentang tampil, tahun terpilih ikut terbawa, dan diagram tetap ada walau tahun kosong
        $this->actingAs($admin)->get(route('dashboard', ['tahun' => $now - 2, 'dari' => $now - 4, 'sampai' => $now]))
            ->assertOk()->assertSee('id="yearTrend"', false)
            ->assertSee('<input type="hidden" name="tahun" value="' . ($now - 2) . '">', false)
            ->assertSee('dokumen ' . ($now - 4) . '–' . $now);

        // Halaman bidang AJT: per seksi, hanya dokumen AJT
        $t = Document::yearlyTrend('ajt', $now - 4, $now);
        $this->assertSame(2, $t['total']);
        $this->assertSame(['Seksi Angkutan & Terminal', 'Seksi Pengujian Kendaraan Bermotor'], array_column($t['series'], 'label'));

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Dokumen per Tahun')->assertSee('id="yearTrend"', false);
        $this->actingAs($admin)->get(route('units.bidang', ['ajt', $now]))->assertOk()->assertSee('Ditumpuk per seksi');
    }

    public function test_no_print_button_for_word(): void
    {
        $this->upload($this->user('dishub'), 'seksi-prasarana-jalan', 'SOP', [
            'file' => UploadedFile::fake()->create('a.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]);
        $this->actingAs($this->user('dishub'))->get(route('documents.show', Document::latest('id')->first()))
            ->assertOk()->assertDontSee('id="printBtn"', false)->assertSee('Unduh file terlebih dahulu');
    }

    // B3 + E4
    public function test_edit_all_fields_and_activity_log(): void
    {
        $ajt = $this->user('admin.ajt');
        $this->upload($ajt, 'seksi-angkutan-terminal', 'SOP');
        $doc = Document::latest('id')->first();
        $oldPath = $doc->file_path;
        Storage::disk('local')->assertExists($oldPath);

        $this->actingAs($ajt)->put(route('documents.update', $doc), [
            'unit_id' => $this->unit('seksi-pengujian-kendaraan-bermotor')->id,
            'classification_id' => $this->cls('seksi-pengujian-kendaraan-bermotor', 'SPT')->id,
            'title' => 'Judul Baru', 'type' => 'url', 'url' => 'https://example.com/a.pdf', 'year' => 2025,
        ])->assertRedirect(route('documents.show', $doc));

        $doc->refresh();
        $this->assertSame(['Judul Baru', 'url', 2025, null], [$doc->title, $doc->type, (int) $doc->year, $doc->file_path]);
        $this->assertSame('SPT', $doc->classification->name);
        Storage::disk('local')->assertMissing($oldPath);

        $this->assertSame(['upload', 'edit'], ActivityLog::orderBy('id')->pluck('action')->all());

        $this->actingAs($ajt)->delete(route('documents.destroy', $doc))->assertRedirect();
        $this->assertSame('hapus', ActivityLog::latest('id')->value('action'));

        $this->actingAs($this->user('dishub'))->get(route('manage.activity.index'))
            ->assertOk()->assertSee('Judul Baru')->assertSee('Admin AJT');
    }

    // B4
    public function test_captcha_is_image_and_single_use(): void
    {
        $res = $this->get(route('captcha'));
        $res->assertOk()->assertHeader('Content-Type', 'image/png');
        $code = session('captcha');

        $this->get(route('login'))->assertDontSee($code);

        $this->post(route('login.attempt'), ['username' => 'dishub', 'password' => 'password123', 'captcha' => 'salah'])
            ->assertSessionHasErrors('captcha');
        $this->assertGuest();

        $this->get(route('captcha'));
        $this->post(route('login.attempt'), ['username' => 'dishub', 'password' => 'password123', 'captcha' => session('captcha')])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    // E1
    public function test_change_own_password(): void
    {
        $u = $this->user('admin.mrll');
        $this->actingAs($u)->put(route('account.password.update'), [
            'current_password' => 'salah', 'password' => 'passwordBaru1',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($u)->put(route('account.password.update'), [
            'current_password' => 'password123', 'password' => 'passwordBaru1',
        ])->assertRedirect(route('dashboard'));

        $this->assertTrue(\Hash::check('passwordBaru1', $u->fresh()->password));
    }

    // E2
    public function test_superadmin_manages_accounts_and_deactivated_user_is_kicked_out(): void
    {
        $this->actingAs($this->user('admin.ajt'))->get(route('manage.users.index'))->assertForbidden();

        $super = $this->user('dishub');
        $this->actingAs($super)->post(route('manage.users.store'), [
            'name' => 'Admin Baru', 'username' => 'admin.baru', 'akses' => 'ppj',
            'password' => 'rahasia123',
        ])->assertRedirect(route('manage.users.index'));
        $baru = $this->user('admin.baru');
        $this->assertSame('ppj', $baru->bidang);

        $this->actingAs($super)->patch(route('manage.users.toggle', $baru))->assertRedirect();
        $this->assertFalse($baru->fresh()->is_active);

        $this->actingAs($baru->fresh())->get(route('dashboard'))->assertRedirect(route('login'));

        // Reset password lewat edit
        $this->actingAs($super)->put(route('manage.users.update', $baru), [
            'name' => 'Admin Baru', 'username' => 'admin.baru', 'akses' => 'ppj',
            'password' => 'resetan123',
        ])->assertRedirect();
        $this->assertTrue(\Hash::check('resetan123', $baru->fresh()->password));

        // Tidak bisa menonaktifkan diri sendiri
        $this->actingAs($super)->patch(route('manage.users.toggle', $super))->assertSessionHasErrors('user');
        $this->assertTrue($super->fresh()->is_active);

        // Hapus akun: dokumennya tetap ada, pengunggah jadi kosong
        $this->actingAs($super)->patch(route('manage.users.toggle', $baru));
        $this->upload($baru->fresh(), 'seksi-prasarana-jalan', 'SOP');
        $doc = Document::latest('id')->first();
        $this->actingAs($super)->delete(route('manage.users.destroy', $baru))->assertRedirect(route('manage.users.index'));
        $this->assertDatabaseMissing('users', ['username' => 'admin.baru']);
        $this->assertNull($doc->fresh()->user_id);
        $this->actingAs($super)->get(route('documents.show', $doc))->assertOk()->assertSee('akun terhapus');

        // Tidak bisa menghapus diri sendiri
        $this->actingAs($super)->delete(route('manage.users.destroy', $super))->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['username' => 'dishub']);
    }

    // Tidak ada pembatasan lihat: semua akun bisa melihat dan mengunduh dokumen semua bidang
    public function test_all_accounts_can_view_documents_of_every_bidang(): void
    {
        $this->upload($this->user('admin.sekretariat'), 'sub-umum-kepegawaian', 'LHKPN', ['title' => 'LHKPN Kepala Dinas']);
        $doc = Document::latest('id')->first();
        $umum = $this->unit('sub-umum-kepegawaian');

        $mrll = $this->user('admin.mrll');
        $this->actingAs($mrll)->get(route('units.show', [$umum, 2026]))->assertOk()->assertSee('LHKPN')->assertSee('Data ASN');
        $this->actingAs($mrll)->get(route('units.classification', [$umum, 2026, $this->cls('sub-umum-kepegawaian', 'LHKPN')]))->assertOk();
        $this->actingAs($mrll)->get(route('documents.show', $doc))->assertOk()->assertDontSee('id="editBtn"', false);
        $this->actingAs($mrll)->get(route('documents.download', $doc))->assertOk();
        $this->actingAs($mrll)->get(route('dashboard'))->assertSee('LHKPN Kepala Dinas');
    }

    public function test_bulk_delete_jenis_data_in_one_query_and_skips_ones_with_documents(): void
    {
        $super = $this->user('dishub');
        $this->upload($super, 'seksi-perparkiran', 'SOP');

        $ids = collect(['Data Jukir', 'Data Korlap Parkir', 'SOP'])
            ->map(fn ($n) => $this->cls('seksi-perparkiran', $n)->id)->all();

        $deletes = 0;
        \DB::listen(function ($q) use (&$deletes) {
            if (str_starts_with(strtolower($q->sql), 'delete from "classifications"') || str_starts_with(strtolower($q->sql), 'delete from `classifications`')) {
                $deletes++;
            }
        });

        $this->actingAs($super)->delete(route('manage.classifications.destroyMany'), ['ids' => $ids])
            ->assertRedirect()->assertSessionHas('success', '2 jenis klasifikasi dokumen dihapus. 1 dilewati karena sudah dipakai dokumen: SOP.');

        $this->assertSame(1, $deletes, 'Hapus banyak harus satu query, bukan perulangan.');
        $this->assertSame(['SOP'], Classification::whereIn('id', $ids)->pluck('name')->all());

        // Semua yang dipilih sudah dipakai dokumen: tidak ada yang dihapus, tampil pesan error
        $this->actingAs($super)->delete(route('manage.classifications.destroyMany'), ['ids' => $ids])
            ->assertSessionHasErrors('name');
        $this->assertSame(['SOP'], Classification::whereIn('id', $ids)->pluck('name')->all());

        // Yang sudah dipakai dokumen: checkbox dan tombol hapus disabled + tooltip singkat
        $sop = $this->cls('seksi-perparkiran', 'SOP');
        $this->actingAs($super)->get(route('manage.classifications.index', ['seksi' => 'seksi-perparkiran']))
            ->assertSee('title="Tidak bisa dihapus, masih dipakai 1 dokumen"', false)
            ->assertSee('aria-label="SOP: Tidak bisa dihapus, masih dipakai 1 dokumen"', false)
            ->assertDontSee('value="' . $sop->id . '" data-name="SOP"', false)
            ->assertDontSee('“SOP” akan dihapus', false);

        $this->actingAs($this->user('admin.mrll'))->delete(route('manage.classifications.destroyMany'), ['ids' => $ids])->assertForbidden();
        $this->actingAs($super)->delete(route('manage.classifications.destroyMany'), [])->assertSessionHasErrors('ids');
    }

    public function test_activity_log_limit_and_infinite_scroll(): void
    {
        $super = $this->user('dishub');
        foreach (range(1, 12) as $i) {
            ActivityLog::create(['user_id' => $super->id, 'action' => 'upload', 'description' => "Log uji {$i}"]);
        }

        // Halaman awal: limit 10, info jumlah, dan alamat potongan berikutnya
        $page = $this->actingAs($super)->get(route('manage.activity.index', ['limit' => 10]))->assertOk()
            ->assertSeeInOrder(['Menampilkan <strong id="logShown">10</strong> dari <strong id="logTotal">12</strong>', '<table class="table">'], false)
            ->assertSee('<option value="10" selected', false);
        $this->assertSame(10, substr_count($page->getContent(), 'class="pill act-upload"'));

        // Infinite scroll: mulai dari data ke-11, sisa 2 baris, tidak ada lagi
        $json = $this->actingAs($super)
            ->get(route('manage.activity.index', ['offset' => 10, 'limit' => 10]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->json();
        $this->assertSame([2, false], [$json['count'], $json['has_more']]);
        $this->assertStringContainsString('Log uji 2', $json['html']);

        // Ganti limit saat baru tampil 5: ambil kekurangannya saja (data ke-6 s.d. 10), masih ada sisa
        $json = $this->actingAs($super)
            ->get(route('manage.activity.index', ['offset' => 5, 'limit' => 5]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->json();
        $this->assertSame([5, true], [$json['count'], $json['has_more']]);

        // Limit di luar pilihan kembali ke 25
        $this->actingAs($super)->get(route('manage.activity.index', ['limit' => 9999]))->assertSee('<option value="25" selected', false);
    }

    public function test_upload_max_10_mb(): void
    {
        $admin = $this->user('admin.mrll');

        // Form menampilkan keterangan & batas untuk pengecekan di browser
        $this->actingAs($admin)->get(route('documents.create'))
            ->assertSee('Ukuran file maksimal <strong>10 MB</strong>', false)
            ->assertSee('data-max-bytes="10485760"', false)
            ->assertSee('accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png"', false);

        // Server tetap menolak walau pengecekan browser dilewati
        $this->upload($admin, 'seksi-perparkiran', 'SOP', ['file' => UploadedFile::fake()->create('besar.pdf', 11 * 1024, 'application/pdf')])
            ->assertSessionHasErrors(['file' => 'Ukuran file maksimal 10 MB.']);
        $this->upload($admin, 'seksi-perparkiran', 'SOP', ['file' => UploadedFile::fake()->create('pas.pdf', 9900, 'application/pdf')])
            ->assertSessionHasNoErrors();

        // Edit: pratinjau file yang sekarang (nama, tipe, ukuran, alamat file) sudah disiapkan; form Tambah tidak
        $doc = Document::latest('id')->first();
        $html = $this->actingAs($admin)->get(route('documents.edit', $doc))->assertOk()->getContent();
        preg_match("/data-current='([^']*)'/", $html, $m);
        $current = json_decode(html_entity_decode($m[1] ?? 'null'), true);
        $this->assertSame(['pas.pdf', 'pdf', Storage::disk('local')->size($doc->file_path), route('documents.file', $doc)],
            [$current['name'], $current['ext'], $current['size'], $current['url']]);
        $this->actingAs($admin)->get(route('documents.create'))->assertSee("data-current='null'", false);
    }

    public function test_recent_panel_links_to_recent_page_with_infinite_scroll(): void
    {
        $super = $this->user('dishub');
        foreach (range(1, 8) as $i) {
            $this->upload($this->user('admin.mrll'), 'seksi-perparkiran', 'SOP', ['title' => "Parkir {$i}"]);
        }
        $this->upload($this->user('admin.ppj'), 'seksi-prasarana-jalan', 'SOP', ['title' => 'Lampu PJU']);

        // Panel dashboard: 6 terbaru + tombol "Lihat lebih banyak" ke halaman Data Terbaru
        $this->actingAs($super)->get(route('dashboard'))
            ->assertSee('Lihat lebih banyak')->assertSee(route('documents.recent'), false);
        // Halaman bidang MRLL: tombol membawa filter bidangnya
        $this->actingAs($super)->get(route('units.bidang', ['mrll', 2026]))
            ->assertSee(route('documents.recent', ['bidang' => 'mrll']), false);

        // Halaman Data Terbaru: urut terbaru, info jumlah, model limit seperti Riwayat
        $this->actingAs($super)->get(route('documents.recent', ['limit' => 10]))->assertOk()
            ->assertSee('Menampilkan <strong id="recentShown">9</strong> dari <strong id="recentTotal">9</strong>', false)
            ->assertSeeInOrder(['Lampu PJU', 'Parkir 8', 'Parkir 1']);

        // Filter bidang + infinite scroll: mulai dari data ke-6, sisa 3 baris
        $json = $this->actingAs($super)
            ->get(route('documents.recent', ['bidang' => 'mrll', 'offset' => 5, 'limit' => 10]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->json();
        $this->assertSame([3, false], [$json['count'], $json['has_more']]);
        $this->assertStringNotContainsString('Lampu PJU', $json['html']);

        // Pencarian judul
        $this->actingAs($super)->get(route('documents.recent', ['q' => 'Lampu']))
            ->assertSee('Menampilkan <strong id="recentShown">1</strong> dari <strong id="recentTotal">1</strong>', false);

        // Pencarian langsung (tanpa tombol Cari): muatan pertama ikut membawa total; muatan lanjutan tidak
        $this->actingAs($super)->get(route('documents.recent'))
            ->assertSee('data-search="#recentSearch"', false)->assertDontSee('</svg> Cari</button>', false);
        $json = $this->actingAs($super)
            ->get(route('documents.recent', ['q' => 'Parkir', 'offset' => 0, 'limit' => 5]), ['X-Requested-With' => 'XMLHttpRequest'])->json();
        $this->assertSame([5, true, 8], [$json['count'], $json['has_more'], $json['total']]);
        $json = $this->actingAs($super)
            ->get(route('documents.recent', ['q' => 'Parkir', 'offset' => 5, 'limit' => 5]), ['X-Requested-With' => 'XMLHttpRequest'])->json();
        $this->assertSame([3, false, null], [$json['count'], $json['has_more'], $json['total']]);

        // Filter tipe: 9 PDF di atas + 1 link + 1 image
        $this->upload($this->user('admin.ppj'), 'seksi-prasarana-jalan', 'SOP', ['title' => 'Link Peta', 'type' => 'url', 'url' => 'https://example.com', 'file' => null]);
        $this->upload($this->user('admin.ppj'), 'seksi-prasarana-jalan', 'SOP', ['title' => 'Foto Lampu', 'file' => UploadedFile::fake()->image('foto.jpg')]);
        $count = fn (string $tipe) => $this->actingAs($super)->get(route('documents.recent', ['tipe' => $tipe]))->viewData('total');
        $this->assertSame([9, 1, 1, 0], [$count('pdf'), $count('link'), $count('image'), $count('excel')]);
        $this->actingAs($super)->get(route('documents.recent', ['tipe' => 'link']))
            ->assertSee('Link Peta')->assertDontSee('Foto Lampu')->assertSee('SOP · Link');

        // Filter tahun & pengunggah (bisa digabung); nilai yang tidak valid dianggap "semua"
        $this->upload($this->user('admin.mrll'), 'seksi-perparkiran', 'SOP', ['title' => 'Parkir Lama', 'year' => 2021]);
        $count = fn (array $q) => $this->actingAs($super)->get(route('documents.recent', $q))->viewData('total');
        $mrll = $this->user('admin.mrll')->id;
        $this->assertSame([1, 9, 1, 12, 12], [
            $count(['tahun' => 2021]),
            $count(['user' => $mrll]),
            $count(['user' => $mrll, 'tahun' => 2021]),
            $count(['tahun' => 1990]),
            $count(['user' => 99999]),
        ]);
        $this->actingAs($super)->get(route('documents.recent', ['tahun' => 2021]))
            ->assertSee('data-listpicker data-label="Tahun"', false)->assertSee('Reset filter');
    }

    public function test_bulk_delete_accounts_in_one_query_and_never_self(): void
    {
        $super = $this->user('dishub');
        $this->upload($this->user('admin.ppj'), 'seksi-prasarana-jalan', 'SOP');
        $doc = Document::latest('id')->first();

        $ids = [$super->id, $this->user('admin.ppj')->id, $this->user('admin.mrll')->id];

        $deletes = 0;
        \DB::listen(function ($q) use (&$deletes) {
            if (preg_match('/^delete from [`"]users[`"]/i', $q->sql)) {
                $deletes++;
            }
        });

        $this->actingAs($super)->delete(route('manage.users.destroyMany'), ['ids' => $ids])
            ->assertRedirect()->assertSessionHas('success', '2 akun dihapus.');

        $this->assertSame(1, $deletes, 'Hapus banyak harus satu query, bukan perulangan.');
        $this->assertDatabaseHas('users', ['username' => 'dishub']);
        $this->assertDatabaseMissing('users', ['username' => 'admin.ppj']);
        $this->assertDatabaseMissing('users', ['username' => 'admin.mrll']);
        $this->assertNotNull($doc->fresh(), 'Dokumen akun yang dihapus tetap ada');

        $this->actingAs($this->user('admin.ajt'))->delete(route('manage.users.destroyMany'), ['ids' => $ids])->assertForbidden();
    }

    // E3
    public function test_superadmin_manages_jenis_data(): void
    {
        $super = $this->user('dishub');
        $parkir = $this->unit('seksi-perparkiran');

        $this->actingAs($super)->post(route('manage.classifications.store'), ['unit_id' => $parkir->id, 'name' => 'Retribusi Parkir'])
            ->assertRedirect();
        $this->assertSame(8, $parkir->classifications()->count());

        $this->actingAs($super)->post(route('manage.classifications.store'), ['unit_id' => $parkir->id, 'name' => 'data jukir'])
            ->assertSessionHasErrors('name');

        $jukir = $this->cls('seksi-perparkiran', 'Data Jukir');
        $this->upload($super, 'seksi-perparkiran', 'Data Jukir');

        // Nonaktifkan: tidak bisa dipakai upload baru, tapi dokumennya tetap terlihat
        $this->actingAs($super)->put(route('manage.classifications.update', $jukir), ['name' => 'Data Jukir', 'sort' => 2])
            ->assertRedirect();
        $this->assertFalse($jukir->fresh()->is_active);
        $this->upload($super, 'seksi-perparkiran', 'Data Jukir')->assertSessionHasErrors('classification_id');
        $this->actingAs($super)->get(route('units.show', [$parkir, 2026]))->assertSee('Data Jukir')->assertSee('nonaktif');

        // Tidak bisa dihapus selama masih punya dokumen
        $this->actingAs($super)->delete(route('manage.classifications.destroy', $jukir))->assertSessionHasErrors('name');
        $this->actingAs($super)->delete(route('manage.classifications.destroy', $this->cls('seksi-perparkiran', 'Retribusi Parkir')))
            ->assertRedirect();
        $this->assertSame(7, $parkir->classifications()->count());
    }

    public function test_bulk_delete_documents_in_one_query_and_only_own_bidang(): void
    {
        $ppj = $this->user('admin.ppj');
        $this->upload($ppj, 'seksi-prasarana-jalan', 'SOP', ['title' => 'PPJ Satu']);
        $this->upload($ppj, 'seksi-prasarana-jalan', 'SOP', ['title' => 'PPJ Dua']);
        $this->upload($this->user('admin.ajt'), 'seksi-angkutan-terminal', 'SOP', ['title' => 'Milik AJT']);
        $docs = Document::orderBy('id')->get();
        $this->assertCount(3, $docs);

        $deletes = $logInserts = 0;
        \DB::listen(function ($q) use (&$deletes, &$logInserts) {
            if (preg_match('/^delete from [`"]documents[`"]/i', $q->sql)) {
                $deletes++;
            }
            if (preg_match('/^insert into [`"]activity_logs[`"]/i', $q->sql)) {
                $logInserts++;
            }
        });

        // Admin PPJ memilih ketiganya: dokumen AJT dilewati karena bukan bidangnya
        $this->actingAs($ppj)->delete(route('documents.destroyMany'), ['ids' => $docs->pluck('id')->all()])
            ->assertRedirect()->assertSessionHas('success', '2 dokumen dihapus. 1 dilewati karena tidak ditemukan atau bukan bidang Anda.');

        $this->assertSame(1, $deletes, 'Hapus banyak dokumen harus satu query, bukan perulangan.');
        $this->assertSame(1, $logInserts, 'Riwayat hapus dicatat dalam satu insert.');
        $this->assertSame(['Milik AJT'], Document::pluck('title')->all());
        $this->assertSame(2, ActivityLog::where('action', 'hapus')->count());
        foreach ($docs->take(2) as $d) {
            Storage::disk('local')->assertMissing($d->file_path);
        }
        Storage::disk('local')->assertExists($docs[2]->file_path);
    }

    public function test_dashboard_shows_latest_6_activities_for_superadmin_only(): void
    {
        $ppj = $this->user('admin.ppj');
        for ($i = 1; $i <= 7; $i++) {
            $this->upload($ppj, 'seksi-prasarana-jalan', 'SOP', ['title' => "Aktivitas {$i}"]);
        }

        $this->actingAs($this->user('dishub'))->get(route('dashboard'))->assertOk()
            ->assertSee('Riwayat Aktivitas')
            ->assertSee('Aktivitas 7')->assertSee('Aktivitas 2')->assertDontSee('&quot;Aktivitas 1&quot;', false)
            ->assertSee(route('manage.activity.index'), false);

        // Admin tidak punya akses Riwayat, jadi panelnya tidak tampil
        $this->actingAs($ppj)->get(route('dashboard'))->assertOk()->assertDontSee('activity-panel', false);
    }

    public function test_lists_have_live_search_and_multi_value_filters(): void
    {
        $super = $this->user('dishub');
        $ppj = $this->user('admin.ppj');
        $this->upload($ppj, 'seksi-prasarana-jalan', 'SOP', ['title' => 'Laporan PDF']);
        $this->upload($ppj, 'seksi-prasarana-jalan', 'SOP', [
            'title' => 'Laporan Word', 'file' => UploadedFile::fake()->create('uji.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]);
        $this->upload($ppj, 'seksi-prasarana-jalan', 'SOP', [
            'title' => 'Laporan Excel', 'file' => UploadedFile::fake()->create('uji.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ]);
        $unit = $this->unit('seksi-prasarana-jalan');
        $sop = $this->cls('seksi-prasarana-jalan', 'SOP');
        $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

        // Daftar dokumen: filter tipe lebih dari satu (?tipe[]=pdf&tipe[]=word)
        $this->actingAs($super)->get(route('units.classification', [$unit, 2026, $sop, 'tipe' => ['pdf', 'word']]))
            ->assertOk()->assertSee('Laporan PDF')->assertSee('Laporan Word')->assertDontSee('Laporan Excel')
            ->assertSee('name="tipe[]"', false)->assertSee('id="bulkDocs"', false);
        $this->actingAs($super)->get(route('units.classification', [$unit, 2026, $sop, 'q' => 'excel', 'offset' => 0, 'limit' => 10]), $ajax)
            ->assertOk()->assertJson(['count' => 1, 'total' => 1, 'has_more' => false]);

        // Data Terbaru: dua tipe sekaligus
        $this->actingAs($super)->get(route('documents.recent', ['tipe' => ['word', 'excel']]))
            ->assertOk()->assertSee('Laporan Word')->assertSee('Laporan Excel')->assertDontSee('Laporan PDF');

        // Halaman seksi: pencarian jenis klasifikasi dokumen
        $this->actingAs($super)->get(route('units.show', [$unit, 2026, 'q' => 'sop', 'offset' => 0, 'limit' => 10]), $ajax)
            ->assertOk()->assertJson(['total' => 1])->assertJsonPath('html', fn ($html) => str_contains($html, 'SOP'));

        // Kelola Akun: cari + filter role lebih dari satu
        $this->actingAs($super)->get(route('manage.users.index', ['role' => ['ppj', 'mrll']]))
            ->assertOk()->assertSee('admin.ppj')->assertSee('admin.mrll')->assertDontSee('admin.ajt');
        $this->actingAs($super)->get(route('manage.users.index', ['q' => 'admin.p', 'offset' => 0, 'limit' => 10]), $ajax)
            ->assertOk()->assertJson(['total' => 1]);

        // Kelola Jenis Klasifikasi Dokumen: cari di seksi terpilih
        $this->actingAs($super)->get(route('manage.classifications.index', ['seksi' => $unit->slug, 'q' => 'sop', 'offset' => 0, 'limit' => 10]), $ajax)
            ->assertOk()->assertJson(['total' => 1]);
    }
}
