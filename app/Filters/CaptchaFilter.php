<?php

namespace App\Filters;

use App\Libraries\SecurityService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

/**
 * CaptchaFilter — CAPTCHA adaptif pada login.
 *
 * Level 1: login normal            → tanpa CAPTCHA.
 * Level 2: gagal berulang (≥ ambang, default 3 dalam 15 menit per IP
 *          atau per email)         → CAPTCHA wajib.
 *
 * Alur:
 *  1. Filter menahan POST /login yang membawa percobaan gagal ≥ ambang
 *     tanpa respons CAPTCHA → redirect /login?captcha=1 (atau 403 JSON).
 *  2. View menampilkan tantangan: widget Turnstile (bila dikonfigurasi)
 *     atau soal aritmetika dari sesi (fallback development).
 *  3. Auth::login memverifikasi respons di sisi server (Turnstile siteverify
 *     atau jawaban sesi) SEBELUM memverifikasi kredensial.
 *
 * CAPTCHA tidak menjadi satu-satunya perlindungan: rate limiting, throttling,
 * dan lockout akun tetap berlaku secara terpisah.
 */
class CaptchaFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Hanya berlaku untuk POST login
        $uri = (string) $request->getUri();
        if (! str_ends_with($uri, '/login')) {
            return null;
        }
        if (! $request->is('post')) {
            return null;
        }

        $config = config('Captcha');
        if (! $config->enabled) {
            return null;
        }

        // Sudah lulus CAPTCHA dalam sesi ini (masih berlaku) → lewatkan.
        $passedAt = (int) session()->get('captcha_passed_at');
        if ($passedAt > 0 && (time() - $passedAt) < 900) {
            return null;
        }

        $security = new SecurityService();
        $ip       = $request->getIPAddress();
        $email    = strtolower(trim((string) $request->getPost('email')));

        $failedIp    = $security->countFailedByIp($ip);
        $failedEmail = $email !== '' ? $security->countFailedByEmail($email) : 0;

        if ($failedIp < $config->threshold && $failedEmail < $config->threshold) {
            return null; // Level 1: login normal
        }

        // Level 2: CAPTCHA diperlukan.
        // Bila request sudah membawa respons CAPTCHA, izinkan lewat —
        // controller yang memverifikasinya di sisi server.
        $hasResponse = $request->getPost('cf-turnstile-response') !== null
            || $request->getPost('captcha_answer') !== null;

        if ($hasResponse) {
            return null;
        }

        session()->set('captcha_required', true);

        // Siapkan tantangan alternatif bila Turnstile tidak dikonfigurasi.
        if (! $security->turnstileConfigured()) {
            $a = random_int(2, 9);
            $b = random_int(2, 9);
            session()->set('captcha_challenge', [
                'q' => $a . ' + ' . $b,
                'a' => (string) ($a + $b),
            ]);
        }

        if ($this->wantsJson($request)) {
            return service('response')
                ->setStatusCode(403)
                ->setJSON([
                    'status'  => 'error',
                    'message' => 'Verifikasi CAPTCHA diperlukan.',
                    'data'    => ['captcha_required' => true],
                    'errors'  => ['captcha' => 'CAPTCHA verification required.'],
                ]);
        }

        return redirect()->to('/login?captcha=1');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function wantsJson(RequestInterface $request): bool
    {
        $accept = $request->getHeaderLine('Accept');
        $xhr    = $request->getHeaderLine('X-Requested-With');

        return str_contains($accept, 'application/json') || $xhr === 'XMLHttpRequest';
    }
}
