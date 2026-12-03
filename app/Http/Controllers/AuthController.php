<?php

namespace App\Http\Controllers;

use App\Models\Region;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    /** Halaman yang memakai captcha. Dipakai juga sebagai batasan parameter route refresh. */
    public const CAPTCHA_CONTEXTS = ['login', 'forgot'];

    private const CAPTCHA_SESSION_KEY = 'captcha';

    /* ------------------------------------------------------------------
     | Login
     * ------------------------------------------------------------------ */

    public function showLogin(Request $request): View
    {
        // Setiap kali halaman dibuka (termasuk setelah gagal login) soal selalu baru.
        return view('auth.login', [
            'captchaQuestion' => $this->newCaptcha($request, 'login'),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'captcha' => ['required', 'integer'],
        ], $this->captchaMessages());

        if (! $this->captchaPasses($request, 'login')) {
            return back()
                ->withErrors(['captcha' => 'Jawaban captcha salah. Silakan jawab soal yang baru.'])
                ->onlyInput('email');
        }

        $credentials = $request->only('email', 'password');

        // Akun yang dinonaktifkan admin tidak bisa masuk.
        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah, atau akun Anda sedang dinonaktifkan.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route(Auth::user()->homeRoute()));
    }

    /* ------------------------------------------------------------------
     | Registrasi
     * ------------------------------------------------------------------ */

    public function showRegister(): View
    {
        return view('auth.register', ['regions' => Region::orderBy('name')->get()]);
    }

    /** Pendaftaran publik selalu menjadi "warga". Admin & petugas dibuat oleh admin. */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'region_id' => ['required', 'exists:regions,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'region_id' => $data['region_id'],
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);
        $user->assignRole(User::ROLE_CITIZEN);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Selamat datang di SIGAP, ' . $user->name . '! Akun Anda sudah aktif.');
    }

    /* ------------------------------------------------------------------
     | Lupa password (simulasi: tanpa email, tanpa password lama)
     * ------------------------------------------------------------------ */

    public function showForgotPassword(Request $request): View
    {
        return view('auth.forgot-password', [
            'captchaQuestion' => $this->newCaptcha($request, 'forgot'),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'captcha' => ['required', 'integer'],
        ], $this->captchaMessages() + [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (! $this->captchaPasses($request, 'forgot')) {
            return back()
                ->withErrors(['captcha' => 'Jawaban captcha salah. Silakan jawab soal yang baru.'])
                ->onlyInput('email');
        }

        $user = User::where('email', $data['email'])->first();

        // 1) Akun tidak ditemukan
        if (! $user) {
            return back()
                ->withErrors(['email' => 'Email tidak terdaftar di SIGAP.'])
                ->onlyInput('email');
        }

        // 2a) Admin: tidak boleh reset mandiri
        if ($user->isAdmin()) {
            return back()
                ->with('info', 'Akun Admin tidak dapat melakukan reset mandiri. Silakan hubungi Pengelola Sistem untuk bantuan reset password.')
                ->onlyInput('email');
        }

        // 2b) Petugas: tidak boleh reset mandiri, direset oleh Admin
        if ($user->isOfficer()) {
            return back()
                ->with('info', 'Akun Petugas tidak dapat melakukan reset mandiri. Silakan hubungi Admin untuk bantuan reset password.')
                ->onlyInput('email');
        }

        // 2c) Akun tanpa peran warga (data tidak wajar) juga ditolak
        if (! $user->isCitizen()) {
            return back()
                ->with('info', 'Akun ini tidak dapat melakukan reset mandiri. Silakan hubungi Pengelola Sistem.')
                ->onlyInput('email');
        }

        // Warga yang dinonaktifkan admin tetap tidak bisa login, jadi reset tidak ada gunanya.
        if (! $user->is_active) {
            return back()
                ->with('info', 'Akun Anda sedang dinonaktifkan. Silakan hubungi Admin Pengelola Sistem untuk mengaktifkannya kembali.')
                ->onlyInput('email');
        }

        // 3) Warga: langsung perbarui kata sandi
        $user->forceFill([
            'password' => Hash::make($data['password']),
            // Memutus sesi "Ingat saya" lama di perangkat lain.
            'remember_token' => Str::random(60),
        ])->save();

        return redirect()
            ->route('login')
            ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
    }

    /* ------------------------------------------------------------------
     | Logout
     * ------------------------------------------------------------------ */

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /* ------------------------------------------------------------------
     | Captcha matematika (berbasis session, tanpa library eksternal)
     * ------------------------------------------------------------------ */

    /** Endpoint AJAX untuk tombol "ganti soal". */
    public function refreshCaptcha(Request $request, string $context): JsonResponse
    {
        return response()->json([
            'question' => $this->newCaptcha($request, $context),
        ]);
    }

    /** Membuat soal baru (penjumlahan/pengurangan 1–10), menyimpan jawabannya di session. */
    private function newCaptcha(Request $request, string $context): string
    {
        $a = random_int(1, 10);
        $b = random_int(1, 10);

        if (random_int(0, 1) === 1) {
            // Pengurangan: angka besar di depan agar hasil tidak negatif.
            if ($a < $b) {
                [$a, $b] = [$b, $a];
            }
            $question = "{$a} − {$b} = ?";
            $answer = $a - $b;
        } else {
            $question = "{$a} + {$b} = ?";
            $answer = $a + $b;
        }

        $request->session()->put(self::CAPTCHA_SESSION_KEY . '.' . $context, $answer);

        return $question;
    }

    /** Mencocokkan jawaban. pull() menghapus jawaban agar satu soal hanya bisa dipakai sekali. */
    private function captchaPasses(Request $request, string $context): bool
    {
        $expected = $request->session()->pull(self::CAPTCHA_SESSION_KEY . '.' . $context);

        return is_int($expected) && (int) $request->input('captcha') === $expected;
    }

    private function captchaMessages(): array
    {
        return [
            'captcha.required' => 'Jawaban captcha wajib diisi.',
            'captcha.integer' => 'Jawaban captcha harus berupa angka.',
        ];
    }
}
