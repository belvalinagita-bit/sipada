<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        // no-store: browser tidak menyimpan halaman login di cache (tombol Back), jadi token CSRF-nya selalu baru.
        return response()->view('auth.login')->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /** Gambar captcha (PNG). Setiap kali dimuat, kode baru disimpan di session. */
    public function captcha()
    {
        $code = substr(str_shuffle('abcdefghjkmnpqrstuvwxyz23456789'), 0, 6);
        session(['captcha' => $code]);

        return response($this->renderCaptcha($code), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'captcha'  => 'required|string',
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'captcha.required'  => 'Kode captcha wajib diisi.',
        ]);

        // Kode captcha hanya berlaku sekali.
        $expected = (string) $request->session()->pull('captcha');

        if ($expected === '' || strtolower(trim($data['captcha'])) !== $expected) {
            return back()->withErrors(['captcha' => 'Kode captcha salah.'])->onlyInput('username');
        }

        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password']], $request->boolean('remember'))) {
            return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
        }

        if (! Auth::user()->is_active) {
            Auth::logout();
            return back()->withErrors(['username' => 'Akun Anda dinonaktifkan. Hubungi Superadmin.'])->onlyInput('username');
        }

        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    /** Huruf digambar miring dengan posisi acak, ditimpa garis dan titik pengganggu. */
    private function renderCaptcha(string $code): string
    {
        $w = 180; $h = 54;
        $img = imagecreatetruecolor($w, $h);
        imagefilledrectangle($img, 0, 0, $w, $h, imagecolorallocate($img, 236, 253, 245));

        $noise = fn () => imagecolorallocate($img, random_int(120, 200), random_int(150, 210), random_int(150, 210));

        for ($i = 0; $i < 6; $i++) {
            imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $noise());
        }

        $x = 10;
        foreach (str_split($code) as $char) {
            // Gambar 1 huruf kecil, perbesar, lalu putar sedikit.
            $glyph = imagecreatetruecolor(12, 18);
            $bg = imagecolorallocate($glyph, 255, 0, 255);
            imagefill($glyph, 0, 0, $bg);
            imagecolortransparent($glyph, $bg);
            imagestring($glyph, 5, 2, 1, $char, imagecolorallocate($glyph, random_int(0, 60), random_int(70, 120), random_int(80, 130)));

            $big = imagecreatetruecolor(26, 38);
            imagefill($big, 0, 0, $bg = imagecolorallocate($big, 255, 0, 255));
            imagecolortransparent($big, $bg);
            imagecopyresized($big, $glyph, 0, 0, 0, 0, 26, 38, 12, 18);

            imagesetinterpolation($big, IMG_NEAREST_NEIGHBOUR);
            $rot = imagerotate($big, random_int(-25, 25), $bg);
            imagecolortransparent($rot, imagecolorat($rot, 0, 0));
            imagecopy($img, $rot, $x, random_int(0, max(0, $h - imagesy($rot))), 0, 0, imagesx($rot), imagesy($rot));
            $x += random_int(24, 28);

            imagedestroy($glyph); imagedestroy($big); imagedestroy($rot);
        }

        for ($i = 0; $i < 4; $i++) {
            imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $noise());
        }
        for ($i = 0; $i < 300; $i++) {
            imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $noise());
        }

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return ob_get_clean();
    }
}
