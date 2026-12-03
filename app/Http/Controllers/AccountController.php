<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/** Pengguna mengganti password-nya sendiri. */
class AccountController extends Controller
{
    public function editPassword()
    {
        return view('account.password');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password'         => ['required', 'different:current_password', Password::min(8)],
        ], [
            'current_password.required'         => 'Password lama wajib diisi.',
            'current_password.current_password' => 'Password lama salah.',
            'password.required'                 => 'Password baru wajib diisi.',
            'password.different'                => 'Password baru harus berbeda dari password lama.',
            'password.min'                      => 'Password baru minimal 8 karakter.',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return redirect()->route('dashboard')->with('success', 'Password berhasil diganti.');
    }
}
