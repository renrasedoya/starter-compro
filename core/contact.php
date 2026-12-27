<?php
declare(strict_types=1);

/** Harus bisa dihubungi: ada alamat email yang benar, atau nomor telepon minimal 8 angka. */
function is_reachable_contact(string $contact): bool
{
    foreach (preg_split('#[\s,;:/|()<>]+#', $contact) ?: [] as $part) {
        if (filter_var($part, FILTER_VALIDATE_EMAIL) !== false) {
            return true;
        }
    }
    // Angka di dalam alamat email yang salah ketik tidak dihitung sebagai nomor telepon
    return preg_match_all('/[0-9]/', preg_replace('/\S*@\S*/', '', $contact) ?? '') >= 8;
}

function handle_contact_submission(): array
{
    // Halaman yang tampil setelah ini sudah membawa token baru dan isian lama, jadi cukup dikirim ulang (bukan dimuat ulang)
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        return ['ok' => false, 'error' => 'Pesan belum terkirim karena halaman terlalu lama terbuka. Isian Anda masih ada, silakan tekan tombol kirim sekali lagi.'];
    }

    // Honeypot anti-spam sederhana (harus kosong)
    $honeypot = input_string($_POST, 'website_url');
    if ($honeypot !== '') {
        // Pura-pura sukses untuk bot tanpa menyimpan ke database
        flash_set('contact_status', 'Terima kasih! Pesan Anda sudah kami terima.');
        return ['ok' => true];
    }

    $name = input_string($_POST, 'name');
    $contact = input_string($_POST, 'contact');
    $message = str_replace("\r\n", "\n", input_string($_POST, 'message')); // sama dengan hitungan maxlength di browser

    if ($name === '' || mb_strlen($name) < 2) {
        return ['ok' => false, 'error' => 'Mohon isi nama lengkap Anda (minimal 2 karakter).'];
    }
    if (!is_reachable_contact($contact)) {
        return ['ok' => false, 'error' => 'Mohon isi nomor WhatsApp yang lengkap atau alamat email yang benar, agar kami bisa membalas.'];
    }
    if ($message === '' || mb_strlen($message) < 5) {
        return ['ok' => false, 'error' => 'Mohon tuliskan pesan atau kebutuhan Anda (minimal 5 karakter).'];
    }

    // Hanya pesan yang lolos pemeriksaan yang dihitung, jadi pengunjung yang salah isi tidak ikut terkunci
    $minutes = record_attempt(attempt_key('kontak'), CONTACT_MAX_MESSAGES);
    if ($minutes > 0) {
        return ['ok' => false, 'error' => 'Terlalu banyak pesan dari jaringan internet Anda. Silakan coba lagi sekitar ' . $minutes . ' menit lagi, atau hubungi kami lewat WhatsApp.'];
    }

    $stmt = db()->prepare('INSERT INTO contact_messages (name, contact, message, is_read) VALUES (?, ?, ?, 0)');
    $stmt->execute([
        mb_substr($name, 0, 120),
        mb_substr($contact, 0, 160),
        mb_substr($message, 0, 3000),
    ]);

    flash_set('contact_status', 'Terima kasih! Pesan Anda berhasil dikirim. Tim kami akan segera menghubungi Anda.');

    // Event GA4/GTM generate_lead dikeluarkan render_footer_hooks() pada halaman konfirmasi
    $_SESSION['datalayer_lead_event'] = [
        'event'     => 'generate_lead',
        'form_name' => 'contact_form',
    ];

    return ['ok' => true];
}
