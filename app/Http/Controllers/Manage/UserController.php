<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Concerns\LoadsInChunks;
use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Kelola akun (khusus Superadmin): tambah, ubah, reset password, aktif/nonaktifkan, hapus (satu atau banyak). */
class UserController extends Controller
{
    use LoadsInChunks;

    /** Pilihan filter status akun. */
    public const STATUSES = ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'];

    /** Daftar akun: cari nama/username ?q=, filter ?role= (superadmin / kode bidang) & ?status=, infinite scroll. */
    public function index(Request $request)
    {
        $q = trim((string) $request->q);
        // Filter bisa lebih dari satu nilai; kosong = semua
        $role = $this->picked($request, 'role', array_keys(User::roleOptions()));
        $status = $this->picked($request, 'status', array_keys(self::STATUSES));

        $query = User::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('name', 'like', $this->like($q))->orWhere('username', 'like', $this->like($q))))
            ->when($role, fn ($w) => $w->where(function ($r) use ($role) {
                if (in_array('superadmin', $role, true)) {
                    $r->orWhere('role', 'superadmin');
                }
                $bidang = array_values(array_diff($role, ['superadmin']));
                if ($bidang) {
                    $r->orWhere(fn ($a) => $a->where('role', 'admin')->whereIn('bidang', $bidang));
                }
            }))
            ->when($status, fn ($w) => $w->whereIn('is_active', array_map(fn ($s) => $s === 'aktif', $status)))
            ->orderByRaw("role = 'superadmin' desc")->orderBy('bidang')->orderBy('name')->orderBy('id');

        if ($request->ajax()) {
            return $this->chunkResponse($request, $query, fn ($users) => view('manage.users._rows', compact('users'))->render());
        }

        $limit = $this->firstLimit($request);
        [$users, $hasMore] = $this->chunk($query, 0, $limit);

        return view('manage.users.index', [
            'users'   => $users,
            'hasMore' => $hasMore,
            'total'   => $this->chunkTotal($query),
            'q'       => $q,
            'role'    => $role,
            'status'  => $status,
            'limit'   => $limit,
            'limits'  => \App\Http\Controllers\DashboardController::LIMITS,
        ]);
    }

    public function create()
    {
        return view('manage.users.form', ['user' => new User(['role' => 'admin', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        User::create($data + [
            'email' => $data['username'] . '@sipada.test',
            'is_active' => true,
        ]);

        return redirect()->route('manage.users.index')->with('success', 'Akun berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('manage.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        // Superadmin tidak bisa menurunkan role-nya sendiri, supaya tidak terkunci dari menu Kelola.
        if ($user->is($request->user()) && $data['role'] !== 'superadmin') {
            return back()->withErrors(['role' => 'Anda tidak bisa mengubah role akun Anda sendiri.'])->withInput();
        }

        // Password dikosongkan = tidak diubah. Password hasil reset langsung bisa dipakai.
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data + ['email' => $data['username'] . '@sipada.test']);

        return redirect()->route('manage.users.index')->with('success', 'Akun berhasil diperbarui.');
    }

    public function toggle(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Akun ' . $user->username . ($user->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    /**
     * Hapus akun permanen. Dokumen yang pernah diupload akun ini tetap ada,
     * pengunggahnya tampil sebagai "akun terhapus" (documents.user_id di-set null).
     */
    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Anda tidak bisa menghapus akun Anda sendiri.']);
        }

        $user->delete();

        return redirect()->route('manage.users.index')->with('success', 'Akun ' . $user->username . ' dihapus.');
    }

    /** Hapus banyak akun sekaligus dalam satu query. Akun sendiri tidak ikut dihapus; dokumennya tetap ada. */
    public function destroyMany(Request $request)
    {
        $count = User::whereIn('id', $this->bulkIds($request))
            ->whereKeyNot($request->user()->id)
            ->delete();

        return back()->with('success', $count . ' akun dihapus.');
    }

    private function bulkIds(Request $request): array
    {
        $data = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ], ['ids.required' => 'Pilih minimal satu akun.']);

        return array_values(array_unique($data['ids']));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user)],
            // Satu pilihan "Role" di form: superadmin, atau kode bidang (sekretariat/ajt/mrll/ppj)
            'akses'    => ['required', Rule::in(array_keys(User::roleOptions()))],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
        ], [
            'name.required'      => 'Nama wajib diisi.',
            'username.required'  => 'Username wajib diisi.',
            'username.regex'     => 'Username hanya boleh huruf kecil, angka, titik, strip, atau garis bawah (tanpa spasi).',
            'username.unique'    => 'Username sudah dipakai.',
            'akses.required'     => 'Role wajib dipilih.',
            'akses.in'           => 'Role tidak dikenal.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
        ]);

        // Simpan ke database dengan format lama: role superadmin|admin + bidang
        $akses = $data['akses'];
        unset($data['akses']);
        $data['role'] = $akses === 'superadmin' ? 'superadmin' : 'admin';
        $data['bidang'] = $akses === 'superadmin' ? null : $akses;

        return $data;
    }
}
