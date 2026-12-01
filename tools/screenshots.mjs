/**
 * Pengambil tangkapan layar dokumentasi (README).
 *
 * Menjalankan aplikasi secara nyata lewat Chrome headless: login (termasuk
 * verifikasi MFA TOTP), lalu memotret setiap halaman menu — publik, admin,
 * pengelola, dan penghuni — beserta beberapa formulir (modal) dan detail.
 *
 * Tiap peran memakai sesi (context) sendiri sehingga sidebar yang tampil
 * sesuai peran. MFA wajib untuk admin & pengelola (Config\Mfa); bila akun
 * pengelola demo belum punya TOTP, script mengaktifkannya lebih dulu.
 *
 * Pemakaian:
 *   1. Pastikan Apache + MySQL berjalan dan aplikasi dapat dibuka.
 *   2. node tools/screenshots.mjs
 *
 * Hasil: docs/screenshots/*.jpg (JPEG kualitas 70, viewport 1440x900).
 * Env opsional: APP_BASE_URL, SHOT_OUT, CHROME_PATH, SHOT_QUALITY.
 */
import { chromium } from 'playwright-core';
import { execFileSync } from 'node:child_process';
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';

const BASE  = process.env.APP_BASE_URL ?? 'http://localhost/kos/public';
const OUT   = path.resolve(process.env.SHOT_OUT ?? 'docs/screenshots');
const PASS  = 'password';
const QUALITY = Number(process.env.SHOT_QUALITY ?? 70);
const CHROME = process.env.CHROME_PATH
    ?? 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const MYSQL = 'C:/xampp/mysql/bin/mysql.exe';

// ---------------------------------------------------------------------------
// Util
// ---------------------------------------------------------------------------
const sql = (q) => execFileSync(MYSQL, ['-u', 'root', '-N', '-B', '-e', `USE kos; ${q}`], {
    encoding: 'utf8',
}).trim();

function base32Decode(str) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const clean = str.replace(/=+$/g, '').toUpperCase();
    let bits = 0;
    let value = 0;
    const out = [];
    for (const ch of clean) {
        const idx = alphabet.indexOf(ch);
        if (idx < 0) continue;
        value = (value << 5) | idx;
        bits += 5;
        if (bits >= 8) {
            out.push((value >>> (bits - 8)) & 0xff);
            bits -= 8;
        }
    }
    return Buffer.from(out);
}

/** Kode TOTP 6 digit (RFC 6238, SHA-1, langkah 30 detik). */
function totp(secret) {
    const counter = BigInt(Math.floor(Date.now() / 1000 / 30));
    const buf = Buffer.alloc(8);
    buf.writeBigUInt64BE(counter);
    const h = crypto.createHmac('sha1', base32Decode(secret)).update(buf).digest();
    const offset = h[19] & 0x0f;
    const bin = ((h[offset] & 0x7f) << 24) | (h[offset + 1] << 16) | (h[offset + 2] << 8) | h[offset + 3];
    return String(bin % 1_000_000).padStart(6, '0');
}

const firstId = (table, where = '1=1') => Number(
    sql(`SELECT id FROM ${table} WHERE ${where} ORDER BY id LIMIT 1;`) || 0,
);

/**
 * MFA wajib untuk role pengelola, tetapi akun demo belum tentu punya TOTP.
 * Aktifkan bila belum ada (idempoten) agar login pengelola tidak terhenti
 * di halaman /mfa/setup.
 */
function ensureManagerTotp() {
    const ok = sql(
        "SELECT COUNT(*) FROM user_totp t JOIN users u ON u.id = t.user_id "
        + "WHERE u.email = 'pengelola@kos.local' AND t.totp_enabled = 1;",
    );
    if (ok !== '0') return;

    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let secret = '';
    for (let i = 0; i < 32; i++) secret += alphabet[crypto.randomInt(alphabet.length)];

    sql(
        "INSERT INTO user_totp (user_id, totp_secret, totp_enabled, totp_verified_at, created_at, updated_at) "
        + `SELECT id, '${secret}', 1, NOW(), NOW(), NOW() FROM users `
        + "WHERE email = 'pengelola@kos.local';",
    );
    console.log('  • TOTP pengelola diaktifkan untuk sesi tangkapan layar');
}

// ---------------------------------------------------------------------------
// Daftar halaman
// ---------------------------------------------------------------------------
const ids = {
    invoice    : firstId('invoices', "status <> 'batal'"),
    complaint  : firstId('complaints'),
    contract   : firstId('contracts'),
    tenant     : firstId('tenants', 'deleted_at IS NULL'),
};

const PUBLIC_SHOTS = [
    { url: '/',                name: '01-beranda-publik',   desc: 'Halaman pembuka (landing) aplikasi' },
    { url: '/login',           name: '02-masuk',            desc: 'Formulir masuk + tombol akun demo' },
    { url: '/forgot-password', name: '03-lupa-sandi',       desc: 'Permintaan tautan setel ulang sandi' },
];

const ADMIN_SHOTS = [
    { url: '/mfa/verify',      name: '04-verifikasi-mfa',   desc: 'Verifikasi MFA TOTP — hasil login admin', table: false },
    { url: '/admin',           name: '05-dasbor-admin',     desc: 'Dasbor admin: ringkasan properti & keuangan' },
    { url: '/admin/properties', name: '06-properti',        desc: 'Daftar properti (kos) yang dikelola' },
    { url: '/admin/properties/create', name: '07-form-properti',   desc: 'Formulir tambah properti', table: false },
    { url: '/admin/managers',  name: '08-pengelola',        desc: 'Daftar pengelola & penugasan properti' },
    { url: '/admin/managers/create', name: '09-form-pengelola', desc: 'Formulir tambah pengelola', table: false },
    { url: '/admin/reports/pendapatan', name: '10-laporan-admin', desc: 'Laporan pendapatan admin (grafik + ekspor PDF/CSV)' },
    { url: '/admin/logs',      name: '11-log-aktivitas',    desc: 'Log aktivitas (audit trail) seluruh pengguna' },
    { url: '/admin/settings',  name: '12-pengaturan',       desc: 'Pengaturan aplikasi (MFA, CAPTCHA, dst.)' },
    { url: '/admin/licenses',  name: '43-lisensi',          desc: 'Lisensi aplikasi: status, aktivasi & penerbitan kunci', table: false },
];

const MANAGER_SHOTS = [
    { url: '/manager',              name: '13-dasbor-pengelola', desc: 'Dasbor pengelola: okupansi, tagihan, keluhan' },
    { url: '/manager/rooms',        name: '14-denah-kamar',      desc: 'Denah kamar: status tersedia/terisi/perawatan' },
    { url: '/manager/rooms',        name: '15-form-kamar',       desc: 'Formulir tambah kamar (modal)', modal: { title: 'Tambah Kamar', url: '/manager/rooms/create' } },
    { url: '/manager/room-types',   name: '16-tipe-kamar',       desc: 'Tipe kamar: harga, kapasitas, deposit' },
    { url: '/manager/facilities',   name: '17-fasilitas',        desc: 'Fasilitas kamar & umum' },
    { url: '/manager/tenants',      name: '18-penghuni',         desc: 'Daftar penghuni + pembuatan akun' },
    { url: '/manager/tenants',      name: '19-form-penghuni',    desc: 'Formulir tambah penghuni (modal)', modal: { title: 'Tambah Penghuni', url: '/manager/tenants/create' } },
    { url: '/manager/contracts',    name: '20-kontrak',          desc: 'Kontrak sewa: aktif, perpanjangan, check-out' },
    { url: '/manager/contracts/create/wizard', name: '21-wizard-kontrak', desc: 'Wizard kontrak (pilih kamar → penghuni → durasi)', table: false },
    { url: '/manager/invoices',     name: '22-tagihan',          desc: 'Tagihan: generate otomatis, terbit, batalkan' },
    { url: `/manager/invoices/${ids.invoice}`, name: '23-detail-tagihan', desc: 'Rincian tagihan + aksi bayar/cetak PDF', table: false },
    { url: '/manager/payments',     name: '24-pembayaran',       desc: 'Pembayaran masuk: verifikasi & tolak' },
    { url: '/manager/deposits',     name: '25-deposit',          desc: 'Deposit penghuni: terima, potong, kembalikan' },
    { url: '/manager/expenses',     name: '26-pengeluaran',      desc: 'Pengeluaran operasional + kategori' },
    { url: '/manager/expense-categories', name: '27-kategori-pengeluaran', desc: 'Kategori pengeluaran' },
    { url: '/manager/meter-readings', name: '28-meteran',        desc: 'Pembacaan meteran listrik per kamar' },
    { url: '/manager/complaints',   name: '29-keluhan',          desc: 'Keluhan penghuni & update penanganan' },
    { url: `/manager/complaints/${ids.complaint}`, name: '30-detail-keluhan', desc: 'Detail keluhan + balasan pengelola', table: false },
    { url: '/manager/maintenance',  name: '31-perawatan',        desc: 'Jadwal & riwayat perawatan' },
    { url: '/manager/inventory',    name: '32-inventaris',       desc: 'Inventaris: stok, mutasi, penyesuaian' },
    { url: '/manager/reports/pendapatan', name: '33-laporan-pengelola', desc: 'Laporan pendapatan pengelola' },
    { url: '/manager/reports/laba_rugi',  name: '34-laba-rugi',   desc: 'Laporan laba/rugi per periode' },
];

const TENANT_SHOTS = [
    { url: '/tenant',         name: '35-dasbor-penghuni', desc: 'Dasbor penghuni: kamar, tagihan, keluhan' },
    { url: '/tenant/invoices', name: '36-tagihan-saya',   desc: 'Tagihan milik penghuni' },
    { url: `/tenant/invoices/${ids.invoice}`, name: '37-detail-tagihan-penghuni', desc: 'Rincian tagihan penghuni', table: false },
    { url: '/tenant/payments', name: '38-pembayaran',    desc: 'Riwayat pembayaran & unggah bukti' },
    { url: '/tenant/complaints', name: '39-keluhan',      desc: 'Keluhan penghuni' },
    { url: '/tenant/complaints/create', name: '40-form-keluhan', desc: 'Formulir ajukan keluhan', table: false },
    { url: '/tenant/contracts', name: '41-kontrak-saya', desc: 'Kontrak & unduh PDF', table: false },
    { url: '/tenant/profile', name: '42-profil',          desc: 'Profil & ganti kata sandi penghuni' },
];

// ---------------------------------------------------------------------------
// Alur
// ---------------------------------------------------------------------------
/** Potret halaman yang sedang terbuka (tanpa navigasi ulang). */
async function capture(page, name) {
    await page.waitForTimeout(500);

    // Sembunyikan debugbar (tombol api) agar tidak menutupi konten.
    const probe = await page.evaluate(() => {
        const el = document.elementFromPoint(window.innerWidth - 24, window.innerHeight - 24);
        document.querySelectorAll('[id*="debugbar" i], [class*="debugbar" i]').forEach((n) => n.remove());
        return el ? `${el.tagName.toLowerCase()}#${el.id || '-'}.${String(el.className || '').slice(0, 40)}` : 'none';
    });
    if (probe && probe !== 'none') console.log(`      pojok kanan bawah: ${probe}`);

    const file = path.join(OUT, `${name}.jpg`);
    await page.screenshot({ path: file, type: 'jpeg', quality: QUALITY });
    const kb = Math.round(fs.statSync(file).size / 1024);
    console.log(`  ✓ ${name}.jpg (${kb} KB) — ${new URL(page.url()).pathname}`);
}

async function shot(page, { url, name, modal, table = true }) {
    await page.goto(BASE + url, { waitUntil: 'load', timeout: 45_000 });

    // Tunggu permintaan AJAX (tabel, statistik dasbor, grafik) benar-benar selesai.
    await page.waitForLoadState('networkidle', { timeout: 12_000 }).catch(() => {});

    if (table) {
        await page.waitForSelector('#data-table tbody tr', { timeout: 10_000 }).catch(() => {});
    }

    if (modal) {
        await page.evaluate(
            ([title, formUrl]) => window.openModalForm({ title, url: formUrl }),
            [modal.title, modal.url],
        );
        await page.waitForSelector('#app-modal:not(.hidden) .modal-body input, #app-modal:not(.hidden) .modal-body select', {
            timeout: 15_000,
        });
    }

    await page.waitForTimeout(1200);

    await capture(page, name);
}

async function login(page, email, onMfa) {
    await page.goto(`${BASE}/login`, { waitUntil: 'load' });
    await page.fill('#email', email);
    await page.fill('#password', PASS);

    // CAPTCHA adaptif (muncul setelah percobaan gagal berulang).
    const captcha = await page.$('#captcha_answer');
    if (captcha) {
        const label = await page.textContent('#captcha-box label').catch(() => '');
        const m = label.match(/(\d+)\s*\+\s*(\d+)/);
        if (m) await page.fill('#captcha_answer', String(Number(m[1]) + Number(m[2])));
    }

    await Promise.all([
        page.waitForNavigation({ waitUntil: 'load' }),
        page.click('#btn-login'),
    ]);

    if (page.url().includes('/mfa/verify')) {
        if (onMfa) await onMfa(page); // potret halaman verifikasi sebelum mengisi kode

        // Kode TOTP harus milik akun yang sedang login.
        const secret = sql(
            "SELECT t.totp_secret FROM user_totp t JOIN users u ON u.id = t.user_id "
            + `WHERE u.email = '${email}' AND t.totp_enabled = 1 LIMIT 1;`,
        );
        if (!secret) throw new Error(`TOTP untuk ${email} tidak ditemukan di database.`);
        await page.fill('#mfa-code', totp(secret));
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'load' }),
            page.click('button:has-text("Verifikasi")'),
        ]);
    }

    await page.waitForTimeout(500);

    if (new URL(page.url()).pathname.endsWith('/login')) {
        throw new Error(`Login gagal untuk ${email} — periksa kata sandi/CAPTCHA.`);
    }

    console.log(`  → masuk sebagai ${email} → ${new URL(page.url()).pathname}`);
}

async function main() {
    fs.mkdirSync(OUT, { recursive: true });

    const browser = await chromium.launch({ executablePath: CHROME, headless: true });
    const ctx = await browser.newContext({
        viewport: { width: 1440, height: 900 },
        deviceScaleFactor: 1,
        locale: 'id-ID',
        timezoneId: 'Asia/Jakarta',
    });
    const page = await ctx.newPage();

    console.log('\n[1/5] Halaman publik');
    for (const s of PUBLIC_SHOTS) await shot(page, s);

    console.log('\n[2/5] Login admin (MFA TOTP)');
    await login(page, 'admin@kos.local', (p) => capture(p, '04-verifikasi-mfa'));

    console.log('\n[3/5] Halaman admin');
    for (const s of ADMIN_SHOTS) {
        if (s.name === '04-verifikasi-mfa') continue; // sudah dipotret saat login
        await shot(page, s);
    }

    // Sesi terpisah sebagai pengelola: sidebar hanya menu pengelola,
    // dan cakupan properti mengikuti penugasan pengelola.
    console.log('\n[4/5] Halaman pengelola (login pengelola@kos.local)');
    ensureManagerTotp();
    const ctxM = await browser.newContext({
        viewport: { width: 1440, height: 900 },
        deviceScaleFactor: 1,
        locale: 'id-ID',
        timezoneId: 'Asia/Jakarta',
    });
    const pageM = await ctxM.newPage();
    await login(pageM, 'pengelola@kos.local');
    for (const s of MANAGER_SHOTS) await shot(pageM, s);

    console.log('\n[5/5] Halaman penghuni');
    const ctx2 = await browser.newContext({
        viewport: { width: 1440, height: 900 },
        locale: 'id-ID',
        timezoneId: 'Asia/Jakarta',
    });
    const page2 = await ctx2.newPage();
    await login(page2, 'penghuni1@kos.local');
    for (const s of TENANT_SHOTS) await shot(page2, s);

    await browser.close();

    const total = fs.readdirSync(OUT).filter((f) => f.endsWith('.jpg'));
    const size = total.reduce((n, f) => n + fs.statSync(path.join(OUT, f)).size, 0);
    console.log(`\nSelesai: ${total.length} gambar, ${Math.round(size / 1024 / 1024 * 10) / 10} MB di ${OUT}\n`);
}

main().catch((err) => {
    console.error(err);
    process.exit(1);
});
