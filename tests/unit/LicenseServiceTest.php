<?php

use App\Libraries\LicenseService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class LicenseServiceTest extends CIUnitTestCase
{
    public function testGeneratedKeyHasValidFormat(): void
    {
        $service = new LicenseService();
        $key     = $service->generate(365);

        $this->assertMatchesRegularExpression('/^LIC(-[0-9A-Z]{5}){4}-[0-9A-Z]{4}$/', $key);
        $this->assertTrue($service->isValidFormat($key), 'Kunci hasil generate harus valid: ' . $key);
    }

    public function testKeyIsAcceptedWithoutDashes(): void
    {
        $service = new LicenseService();
        $key     = $service->generate(30);
        $flat    = str_replace('-', '', $key);

        $this->assertTrue($service->isValidFormat($flat));
    }

    public function testTamperedKeyIsRejected(): void
    {
        $service = new LicenseService();
        $key     = $service->generate(365);

        // Ubah satu karakter badan tanpa memperbaiki checksum.
        $body = substr($key, 4);
        $first = $body[0] === 'A' ? 'B' : 'A';
        $tampered = 'LIC-' . $first . substr($body, 1);

        $this->assertNotSame($key, $tampered);
        $this->assertFalse($service->isValidFormat($tampered));
    }

    public function testGarbageKeyIsRejected(): void
    {
        $service = new LicenseService();

        $this->assertFalse($service->isValidFormat(''));
        $this->assertFalse($service->isValidFormat('LIC-12345'));
        $this->assertFalse($service->isValidFormat('bukan-kode-lisensi'));
    }

    public function testKeyCarriesExpiry(): void
    {
        $service = new LicenseService();

        $dated = $service->expiryFromKey($service->generate(30));
        $this->assertNotNull($dated);
        $this->assertEqualsWithDelta(strtotime($dated), time() + 30 * 86400, 90000);

        // 0 hari = selamanya → tanpa tanggal kedaluwarsa.
        $this->assertNull($service->expiryFromKey($service->generate(0)));
    }
}
