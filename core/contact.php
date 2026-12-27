<?php
declare(strict_types=1);

function handle_contact_submission(): array
{
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        return ['ok' => false, 'error' => 'Sesi formulir kedaluwarsa. Silakan muat ulang halaman dan coba lagi.'];
    }

    // Honeypot anti-spam sederhana (harus kosong)
    $honeypot = trim((string) ($_POST['website_url'] ?? ''));
    if ($honeypot !== '') {
        // Pura-pura sukses untuk bot tanpa menyimpan ke database
        flash_set('contact_status', 'Terima kasih! Pesan Anda sudah kami terima.');
        return ['ok' => true];
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $contact = trim((string) ($_POST['contact'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($name === '' || mb_strlen($name) < 2) {
        return ['ok' => false, 'error' => 'Mohon isi nama lengkap Anda (minimal 2 karakter).'];
    }
    if ($contact === '' || mb_strlen($contact) < 5) {
        return ['ok' => false, 'error' => 'Mohon isi nomor WhatsApp atau alamat email yang dapat dihubungi.'];
    }
    if ($message === '' || mb_strlen($message) < 5) {
        return ['ok' => false, 'error' => 'Mohon tuliskan pesan atau kebutuhan Anda (minimal 5 karakter).'];
    }

    $stmt = db()->prepare('INSERT INTO contact_messages (name, contact, message, is_read) VALUES (?, ?, ?, 0)');
    $stmt->execute([
        mb_substr($name, 0, 120),
        mb_substr($contact, 0, 160),
        mb_substr($message, 0, 3000),
    ]);

    flash_set('contact_status', 'Terima kasih! Pesan Anda berhasil dikirim. Tim kami akan segera menghubungi Anda.');

    // Push event GA4/GTM generate_lead pada halaman konfirmasi
    $_SESSION['datalayer_lead_event'] = [
        'event'     => 'generate_lead',
        'form_name' => 'contact_form',
    ];

    return ['ok' => true];
}
