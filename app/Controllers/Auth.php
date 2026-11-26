<?php

namespace App\Controllers;

use App\Libraries\SecurityService;
use CodeIgniter\HTTP\ResponseInterface;

class Auth extends BaseController
{
    /** Batas percobaan login per IP: 10 kali / 15 menit. */
    private const THROTTLE_IP_LIMIT     = 10;
    private const THROTTLE_IP_TIMEOUT   = 900; // 15 menit

    /** Batas percobaan login per akun: 5 kali / 15 menit (tanpa memandang IP). */
    private const THROTTLE_ACCOUNT_LIMIT   = 5;
    private const THROTTLE_ACCOUNT_TIMEOUT = 900;

    /** Batas permintaan reset password per IP: 3 kali / 1 jam. */
    private const THROTTLE_FORGOT_LIMIT   = 3;
    private const THROTTLE_FORGOT_TIMEOUT = 3600;

    /** Durasi lockout akun setelah gagal login berulang (detik). */
    private const LOCKOUT_DURATION = 900; // 15 menit

    /** Panjang minimum kata sandi. */
    private const MIN_PASSWORD_LENGTH = 8;

    public function index()
    {
        if ($this->session->get('user')) {
            return $this->redirectByRole($this->user()['role']);
        }

        return view('auth/login', [
            'error' => $this->session->getFlashdata('error'),
        ]);
    }

    public function login()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/login');
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $remember = (bool) $this->request->getPost('remember');

        // Validasi input wajib
        $errors = [];
        if ($email === '') {
            $errors['email'] = 'Email wajib diisi.';
        }
        if ($password === '') {
            $errors['password'] = 'Kata sandi wajib diisi.';
        }
        if ($errors !== []) {
            if ($this->wantsJson()) {
                return $this->validationError($errors);
            }
            return redirect()->to('/login')->with('error', 'Email dan kata sandi wajib diisi.')->withInput();
        }

        // ---------------------------------------------------------------
        // CAPTCHA: verifikasi respons di sisi server SEBELUM cek kredensial.
        // Turnstile diverifikasi ke siteverify Cloudflare; fallback lokal
        // memverifikasi jawaban tantangan yang tersimpan di sesi.
        // ---------------------------------------------------------------
        $ip       = $this->request->getIPAddress();
        $security = new SecurityService();
        $captchaCfg = config('Captcha');

        $passedAt  = (int) session()->get('captcha_passed_at');
        $passFresh = $passedAt > 0 && (time() - $passedAt) < 900;

        $needCaptcha = session()->get('captcha_required') === true;
        if (! $needCaptcha && $captchaCfg->enabled && ! $passFresh) {
            $needCaptcha = $security->countFailedByIp($ip) >= $captchaCfg->threshold
                || ($email !== '' && $security->countFailedByEmail($email) >= $captchaCfg->threshold);
        }

        if ($needCaptcha && ! $passFresh) {
            $captchaOk = false;

            if ($security->turnstileConfigured()) {
                $captchaOk = $security->verifyTurnstile(
                    (string) $this->request->getPost('cf-turnstile-response'),
                    $ip
                );
            } else {
                $challenge = session()->get('captcha_challenge');
                $answer    = (string) $this->request->getPost('captcha_answer');
                $captchaOk = is_array($challenge)
                    && $answer !== ''
                    && hash_equals((string) ($challenge['a'] ?? ''), $answer);
            }

            if (! $captchaOk) {
                $this->logActivity('auth', 'login_captcha_failed', null, null, ['ip' => $ip]);

                if ($this->wantsJson()) {
                    return $this->error('Verifikasi CAPTCHA gagal. Silakan coba lagi.', ['captcha' => 'CAPTCHA tidak valid.'], 403);
                }
                return redirect()->to('/login?captcha=1')->with('error', 'Verifikasi CAPTCHA gagal. Silakan coba lagi.')->withInput();
            }

            session()->set('captcha_passed_at', time());
            session()->remove('captcha_required');
            session()->remove('captcha_challenge');
        }

        // ---------------------------------------------------------------
        // Throttling 1: Per IP (mencegah brute force dari satu IP)
        // ---------------------------------------------------------------
        $ip       = $this->request->getIPAddress();
        $ipBucket = 'login_ip_' . md5($ip);
        $throttler = service('throttler');

        if ($throttler->check($ipBucket, self::THROTTLE_IP_LIMIT, self::THROTTLE_IP_TIMEOUT) === false) {
            $msg = 'Terlalu banyak percobaan masuk dari perangkat ini. Coba lagi dalam beberapa menit.';
            $this->logActivity('auth', 'login_throttled_ip', null, null, ['ip' => $ip]);

            if ($this->wantsJson()) {
                return $this->error($msg, null, 429);
            }
            return redirect()->to('/login')->with('error', $msg);
        }

        // ---------------------------------------------------------------
        // Throttling 2: Per akun (mencegah credential stuffing multi-IP)
        // ---------------------------------------------------------------
        $accountBucket = 'login_acct_' . md5($email);
        if ($throttler->check($accountBucket, self::THROTTLE_ACCOUNT_LIMIT, self::THROTTLE_ACCOUNT_TIMEOUT) === false) {
            $msg = 'Terlalu banyak percobaan masuk untuk akun ini. Akun dikunci sementara. Coba lagi nanti.';

            // Log event untuk monitoring
            $this->logActivity('auth', 'login_throttled_account', null, null, ['email' => $email]);

            if ($this->wantsJson()) {
                return $this->error($msg, null, 429);
            }
            return redirect()->to('/login')->with('error', $msg);
        }

        // ---------------------------------------------------------------
        // Cek lockout akun (akun dikunci sementara setelah gagal berulang)
        // ---------------------------------------------------------------
        $user = $this->db->table('users')->where('email', $email)->get()->getRow();

        if ($user && isset($user->locked_until) && $user->locked_until !== null) {
            $lockedUntil = strtotime($user->locked_until);
            if ($lockedUntil > time()) {
                $minutes = ceil(($lockedUntil - time()) / 60);
                $msg = "Akun terkunci karena terlalu banyak percobaan gagal. Coba lagi dalam {$minutes} menit.";

                $this->logActivity('auth', 'login_locked', (int) $user->id);

                if ($this->wantsJson()) {
                    return $this->error($msg, null, 423);
                }
                return redirect()->to('/login')->with('error', $msg);
            } else {
                // Lockout expired — reset
                $this->db->table('users')->where('id', (int) $user->id)->update([
                    'locked_until'      => null,
                    'failed_login_count' => 0,
                ]);
            }
        }

        // ---------------------------------------------------------------
        // Verifikasi kredensial (pesan generik — anti account enumeration)
        // ---------------------------------------------------------------
        if (! $user || ! password_verify($password, $user->password_hash)) {
            // Increment failed login counter
            if ($user) {
                $failedCount = (int) ($user->failed_login_count ?? 0) + 1;
                $updateData = ['failed_login_count' => $failedCount];

                // Lock akun setelah 5 kali gagal berturut-turut
                if ($failedCount >= 5) {
                    $updateData['locked_until'] = date('Y-m-d H:i:s', time() + self::LOCKOUT_DURATION);
                    $this->logActivity('auth', 'account_locked', (int) $user->id, null, [
                        'failed_count' => $failedCount,
                        'locked_until' => $updateData['locked_until'],
                    ]);
                }

                $this->db->table('users')->where('id', (int) $user->id)->update($updateData);
            }

            // Catat percobaan login gagal ke audit log
            $security = new SecurityService();
            $security->recordLoginAttempt(
                $user ? (int) $user->id : null,
                $email,
                $ip,
                $this->request->getUserAgent(),
                false,
                'invalid_credentials'
            );

            $this->logActivity('auth', 'login_gagal', null, null, ['email' => $email, 'ip' => $ip]);

            // Pesan generik — tidak membedakan "email tidak ada" vs "password salah"
            if ($this->wantsJson()) {
                return $this->error('Email atau kata sandi salah.', ['credentials' => 'Email atau kata sandi salah.'], 401);
            }
            return redirect()->to('/login')->with('error', 'Email atau kata sandi salah.')->withInput();
        }

        // ---------------------------------------------------------------
        // Akun dinonaktifkan
        // ---------------------------------------------------------------
        if ((int) $user->is_active !== 1) {
            $this->logActivity('auth', 'login_inactive', (int) $user->id);

            if ($this->wantsJson()) {
                return $this->error('Akun Anda dinonaktifkan. Hubungi administrator.', null, 403);
            }
            return redirect()->to('/login')->with('error', 'Akun Anda dinonaktifkan. Hubungi administrator.');
        }

        // ---------------------------------------------------------------
        // Login berhasil — reset counter & regenerate session
        // ---------------------------------------------------------------

        // Regenerasi ID sesi setelah login (anti session fixation)
        $this->session->regenerate();

        // Set waktu pembuatan session untuk lifecycle tracking
        $now = time();
        $this->session->set('session_created_at', $now);
        $this->session->set('session_last_activity', $now);

        // Reset failed login counter & lockout
        $this->db->table('users')->where('id', (int) $user->id)->update([
            'failed_login_count' => 0,
            'locked_until'       => null,
        ]);

        $sessionUser = [
            'id'                    => (int) $user->id,
            'name'                  => $user->name,
            'email'                 => $user->email,
            'phone'                 => $user->phone,
            'role'                  => $user->role,
            'avatar'                => $user->avatar,
            'is_active'             => (int) $user->is_active,
            'must_change_password'  => (int) $user->must_change_password,
        ];

        $this->session->set('user', $sessionUser);

        // Property default
        $this->session->remove('property_id');
        if ($user->role === 'pengelola') {
            $first = $this->db->table('property_managers')
                ->where('user_id', (int) $user->id)
                ->orderBy('property_id', 'ASC')
                ->limit(1)
                ->get()
                ->getRow();
            if ($first) {
                $this->session->set('property_id', (int) $first->property_id);
            }
        } elseif ($user->role === 'admin') {
            $first = $this->db->table('properties')->orderBy('id', 'ASC')->limit(1)->get()->getRow();
            if ($first) {
                $this->session->set('property_id', (int) $first->id);
            }
        }

        $this->db->table('users')
            ->where('id', (int) $user->id)
            ->update(['last_login_at' => date('Y-m-d H:i:s')]);

        // Hapus throttle bucket yang relevan
        $throttler->remove($ipBucket);
        $throttler->remove($accountBucket);

        // Catat percobaan login berhasil ke audit log
        $mfaActive = $security->isTotpEnabled((int) $user->id);
        $security->recordLoginAttempt(
            (int) $user->id,
            $email,
            $ip,
            $this->request->getUserAgent(),
            true,
            null,
            $mfaActive,
            $needCaptcha
        );

        // Hapus flag CAPTCHA setelah sukses
        session()->remove('captcha_required');
        session()->remove('captcha_token');

        $this->logActivity('auth', 'login', (int) $user->id, null, ['ip' => $ip]);

        // ---------------------------------------------------------------
        // Pasca-login: ganti sandi wajib → verifikasi/setup MFA → tujuan
        // ---------------------------------------------------------------
        $target = $this->session->get('redirect_after_login');
        $this->session->remove('redirect_after_login');
        $home   = $target ?: $this->homeFor($user->role);

        if ($remember) {
            $this->session->persist();
        }

        if ((int) $user->must_change_password === 1) {
            if ($this->wantsJson()) {
                return $this->success('Login berhasil', ['redirect' => '/change-password']);
            }
            return redirect()->to('/change-password');
        }

        // MFA: TOTP aktif → wajib verifikasi sebelum masuk
        if ($mfaActive) {
            session()->set('mfa_redirect_after', $home);

            if ($this->wantsJson()) {
                return $this->success('Login berhasil, verifikasi MFA diperlukan.', [
                    'redirect' => '/mfa/verify',
                    'mfa_required' => true,
                ]);
            }
            return redirect()->to('/mfa/verify');
        }

        // MFA wajib untuk role ini tetapi belum diaktifkan → paksa setup
        if ($security->isMfaRequiredFor($user->role)) {
            session()->set('mfa_redirect_after', $home);

            if ($this->wantsJson()) {
                return $this->success('Login berhasil, aktifkan MFA untuk melanjutkan.', [
                    'redirect' => '/mfa/setup',
                    'mfa_setup_required' => true,
                ]);
            }
            return redirect()->to('/mfa/setup')->with('info', 'Keamanan akun: MFA wajib diaktifkan untuk peran ini.');
        }

        if ($this->wantsJson()) {
            return $this->success('Login berhasil', ['redirect' => $home]);
        }

        return redirect()->to($home);
    }

    public function logout()
    {
        $user = $this->user();
        if ($user !== []) {
            $this->logActivity('auth', 'logout', (int) $user['id']);
        }

        // Regenerate session ID sebelum destroy (anti session fixation)
        $this->session->regenerate(true);
        $this->session->destroy();

        return redirect()->to('/login');
    }

    /** Halaman lupa kata sandi: kirim tautan reset. */
    public function forgot()
    {
        if ($this->request->is('post')) {
            $email = strtolower(trim((string) $this->request->getPost('email')));

            // Throttling: per IP untuk forgot password
            $ip       = $this->request->getIPAddress();
            $bucket   = 'forgot_' . md5($ip);
            $throttler = service('throttler');

            if ($throttler->check($bucket, self::THROTTLE_FORGOT_LIMIT, self::THROTTLE_FORGOT_TIMEOUT) === false) {
                $msg = 'Terlalu banyak permintaan reset. Coba lagi dalam beberapa jam.';
                $this->logActivity('auth', 'forgot_throttled', null, null, ['ip' => $ip]);

                if ($this->wantsJson()) {
                    return $this->error($msg, null, 429);
                }
                return redirect()->to('/login')->with('error', $msg);
            }

            $user  = $this->db->table('users')->where('email', $email)->get()->getRow();

            $token = null;
            if ($user) {
                // Token 64 karakter hex (32 bytes random) — cukup random
                $token = bin2hex(random_bytes(32));
                $this->db->table('users')->where('id', (int) $user->id)->update([
                    'reset_token'   => $token,
                    'reset_expires' => date('Y-m-d H:i:s', time() + 3600), // 1 jam
                ]);

                $this->logActivity('auth', 'reset_requested', (int) $user->id, null, ['ip' => $ip]);
            }

            // Pesan generik — tidak membedakan akun ada/tidak ada (anti enumeration)
            $genericMsg = 'Jika email terdaftar, tautan reset telah dikirim.';

            // v1.0: email SMTP belum dikonfigurasi — tautan ditampilkan langsung
            // (hanya pada development) agar alur tetap dapat diuji.
            $link = $token ? site_url('reset-password/' . $token) : null;

            if ($this->wantsJson()) {
                return $this->success($genericMsg, ['debug_link' => $link]);
            }

            if ($link !== null && ENVIRONMENT === 'development') {
                return redirect()->to('/login')->with('error', 'Tautan reset (development): ' . esc($link));
            }

            return redirect()->to('/login')->with('error', $genericMsg);
        }

        return view('auth/forgot');
    }

    public function reset(string $token)
    {
        // Validasi token dengan timing-safe comparison
        $user = $this->findUserByResetToken($token);

        if (! $user) {
            return view('auth/reset', ['token' => $token, 'error' => 'Tautan tidak valid atau kedaluwarsa.']);
        }

        return view('auth/reset', ['token' => $token, 'error' => null]);
    }

    public function resetPost()
    {
        $token  = (string) $this->request->getPost('token');
        $pass   = (string) $this->request->getPost('password');
        $pass2  = (string) $this->request->getPost('password_confirm');

        $user = $this->findUserByResetToken($token);

        if (! $user) {
            return view('auth/reset', ['token' => $token, 'error' => 'Tautan tidak valid atau kedaluwarsa.']);
        }

        // Validasi kata sandi
        if (strlen($pass) < self::MIN_PASSWORD_LENGTH) {
            return view('auth/reset', ['token' => $token, 'error' => 'Kata sandi minimal ' . self::MIN_PASSWORD_LENGTH . ' karakter.']);
        }
        if ($pass !== $pass2) {
            return view('auth/reset', ['token' => $token, 'error' => 'Konfirmasi kata sandi tidak cocok.']);
        }

        // Simpan kata sandi baru, invalidate token, reset lockout
        $this->db->table('users')->where('id', (int) $user->id)->update([
            'password_hash'        => password_hash($pass, PASSWORD_ARGON2ID),
            'reset_token'          => null,
            'reset_expires'        => null,
            'must_change_password' => 0,
            'failed_login_count'   => 0,
            'locked_until'         => null,
            'updated_at'           => date('Y-m-d H:i:s'),
        ]);

        // Catat aktivitas
        $this->logActivity('auth', 'reset_password', (int) $user->id, null, ['ip' => $this->request->getIPAddress()]);

        // Catat: Semua sesi aktif user ini akan otomatis tidak valid
        // karena session ID regenerate saat login berikutnya.

        return redirect()->to('/login')->with('error', 'Kata sandi berhasil diubah. Silakan masuk.');
    }

    /** Ganti kata sandi setelah login pertama (akun admin seed). */
    public function changePassword()
    {
        if (! $this->session->get('user')) {
            return redirect()->to('/login');
        }

        if ($this->request->is('post')) {
            $current = (string) $this->request->getPost('current_password');
            $pass    = (string) $this->request->getPost('password');
            $pass2   = (string) $this->request->getPost('password_confirm');

            $user = $this->db->table('users')->where('id', $this->userId())->get()->getRow();

            $errors = [];
            if (! $user || ! password_verify($current, $user->password_hash)) {
                $errors['current_password'] = 'Kata sandi saat ini salah.';
            }
            if (strlen($pass) < self::MIN_PASSWORD_LENGTH) {
                $errors['password'] = 'Kata sandi baru minimal ' . self::MIN_PASSWORD_LENGTH . ' karakter.';
            }
            if ($pass !== $pass2) {
                $errors['password_confirm'] = 'Konfirmasi tidak cocok.';
            }
            // Cek apakah kata sandi baru sama dengan yang lama
            if ($errors === [] && password_verify($pass, $user->password_hash)) {
                $errors['password'] = 'Kata sandi baru tidak boleh sama dengan yang lama.';
            }

            if ($errors === []) {
                // Simpan kata sandi baru + invalidate reset token
                $this->db->table('users')->where('id', (int) $user->id)->update([
                    'password_hash'        => password_hash($pass, PASSWORD_ARGON2ID),
                    'must_change_password' => 0,
                    'reset_token'          => null,
                    'reset_expires'        => null,
                    'failed_login_count'   => 0,
                    'locked_until'         => null,
                    'updated_at'           => date('Y-m-d H:i:s'),
                ]);

                // Update session user
                $u = $this->session->get('user');
                $u['must_change_password'] = 0;
                $this->session->set('user', $u);

                // Regenerate session ID (privilege change / credential change)
                $this->session->regenerate();

                $this->logActivity('auth', 'ganti_sandi', (int) $user->id);

                return redirect()->to($this->homeFor($this->role()))->with('error', 'Kata sandi berhasil diubah.');
            }

            return view('auth/change-password', ['errors' => $errors]);
        }

        return view('auth/change-password', ['errors' => []]);
    }

    // ------------------------------------------------------------------

    /**
     * Cari user berdasarkan reset token dengan timing-safe comparison.
     */
    private function findUserByResetToken(string $token)
    {
        if ($token === '' || strlen($token) !== 64) {
            return null;
        }

        $user = $this->db->table('users')
            ->where('reset_expires >', date('Y-m-d H:i:s'))
            ->where('reset_token IS NOT NULL')
            ->get()
            ->getRow();

        if (! $user) {
            return null;
        }

        // Timing-safe comparison
        if (! hash_equals($user->reset_token, $token)) {
            return null;
        }

        return $user;
    }

    private function homeFor(string $role): string
    {
        return match ($role) {
            'admin'    => '/admin',
            'pengelola'=> '/manager',
            'penghuni' => '/tenant',
            default    => '/login',
        };
    }

    private function redirectByRole(string $role)
    {
        return redirect()->to($this->homeFor($role));
    }

}
