<?php
declare(strict_types=1);
/** @var array|null $contactResult */
/** @var string $redirectTarget */
$flash = flash_get('contact_status');
$redirectTo = $redirectTarget ?? url_path('/kontak');
?>
<div class="card">
    <h3>Kirim Pesan kepada Kami</h3>
    <p class="form-intro">Isi formulir singkat di bawah ini, tim kami akan merespons pada hari kerja.</p>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <?php if (!empty($contactResult) && !$contactResult['ok']): ?>
        <div class="alert alert-error"><?= e($contactResult['error'] ?? 'Terjadi kesalahan.') ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url_path('/kontak')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="contact_submit">
        <input type="hidden" name="redirect_to" value="<?= e($redirectTo) ?>">

        <!-- Honeypot anti-spam (jangan dihapus) -->
        <div class="hp-field" aria-hidden="true">
            <label for="website_url">Website</label>
            <input type="text" id="website_url" name="website_url" tabindex="-1" autocomplete="off">
        </div>

        <div class="form-group">
            <label class="form-label" for="contact_name">Nama Lengkap *</label>
            <input
                type="text"
                id="contact_name"
                name="name"
                class="form-control"
                required
                minlength="2"
                maxlength="120"
                placeholder="Contoh: Budi Santoso"
                value="<?= e(input_string($_POST, 'name')) ?>"
            >
        </div>

        <div class="form-group">
            <label class="form-label" for="contact_info">Nomor WhatsApp / Email *</label>
            <input
                type="text"
                id="contact_info"
                name="contact"
                class="form-control"
                required
                maxlength="160"
                placeholder="Contoh: 0812-3456-7890 atau budi@perusahaan.id"
                value="<?= e(input_string($_POST, 'contact')) ?>"
            >
        </div>

        <div class="form-group">
            <label class="form-label" for="contact_message">Pesan atau Kebutuhan Anda *</label>
            <textarea
                id="contact_message"
                name="message"
                rows="4"
                class="form-control"
                required
                minlength="5"
                maxlength="3000"
                placeholder="Ceritakan singkat kebutuhan bisnis Anda..."
            ><?= e(input_string($_POST, 'message')) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
            Kirim Pesan Sekarang
        </button>
    </form>
</div>
