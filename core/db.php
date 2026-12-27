<?php
declare(strict_types=1);

const DEFAULT_ADMIN_PASSWORD = 'admin123';

// Naikkan angka ini setiap kali init_database() berubah (tabel atau setting default baru)
const DB_SCHEMA_VERSION = 1;

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!is_dir(STORAGE_DIR)) {
        mkdir(STORAGE_DIR, 0755, true);
    }

    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    // Hanya bisa dibaca akun hosting ini, jadi tetap terlindungi walau server mengabaikan .htaccess
    if (fileperms(DB_PATH) & 0077) {
        @chmod(DB_PATH, 0600);
    }

    $pdo->exec('PRAGMA busy_timeout = 5000;');
    $pdo->exec('PRAGMA foreign_keys = ON;');

    if (db_schema_version($pdo) < DB_SCHEMA_VERSION) {
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            // Cek ulang setelah memegang kunci: request lain bisa saja sudah menyelesaikannya
            if (db_schema_version($pdo) < DB_SCHEMA_VERSION) {
                init_database($pdo);
                $pdo->exec('PRAGMA user_version = ' . DB_SCHEMA_VERSION);
            }
            $pdo->exec('COMMIT');
        } catch (Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    return $pdo;
}

function db_schema_version(PDO $pdo): int
{
    return (int) $pdo->query('PRAGMA user_version')->fetchColumn();
}

function init_database(PDO $pdo): void
{
    // Data contoh hanya untuk database yang benar-benar baru, bukan yang isinya sengaja dihapus user
    $isNewDb = (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'settings'")->fetchColumn() === 0;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT (datetime('now', '+7 hours'))
        );

        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            created_at TEXT NOT NULL DEFAULT (datetime('now', '+7 hours'))
        );

        CREATE TABLE IF NOT EXISTS articles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NULL,
            title TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            excerpt TEXT NOT NULL DEFAULT '',
            content TEXT NOT NULL DEFAULT '',
            featured_image TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published')),
            meta_title TEXT NOT NULL DEFAULT '',
            meta_description TEXT NOT NULL DEFAULT '',
            published_at TEXT NULL,
            created_at TEXT NOT NULL DEFAULT (datetime('now', '+7 hours')),
            updated_at TEXT NOT NULL DEFAULT (datetime('now', '+7 hours')),
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        );

        CREATE TABLE IF NOT EXISTS contact_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            contact TEXT NOT NULL,
            message TEXT NOT NULL,
            is_read INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime('now', '+7 hours'))
        );

        CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT NOT NULL DEFAULT ''
        );

        CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip TEXT NOT NULL,
            attempted_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_login_attempts_ip ON login_attempts (ip, attempted_at);
    ");

    // Seed user admin jika belum ada
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount === 0) {
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
        $stmt->execute(['admin', password_hash(DEFAULT_ADMIN_PASSWORD, PASSWORD_DEFAULT)]);
    }

    // Seed settings default jika belum ada
    $defaultSettings = [
        'site_name'        => 'PT Nusantara Digital',
        'site_tagline'     => 'Contoh Tagline: Tulis Kalimat Utama Bisnis Anda di Sini',
        'meta_description' => 'Contoh deskripsi singkat. Ganti lewat Admin Panel dengan penjelasan tentang bisnis Anda, layanan utama, dan siapa yang Anda bantu.',
        'whatsapp_number'  => '6281234567890',
        'contact_email'    => 'halo@nusantaradigital.co.id',
        'contact_address'  => 'Jl. Jenderal Sudirman Kav. 28, Jakarta Selatan',
        'site_logo'        => '',
        'site_favicon'     => '',
        'default_og_image' => '',
        'header_scripts'   => '',
        'body_scripts'     => '',
        'footer_scripts'   => '',
    ];

    $setStmt = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
    foreach ($defaultSettings as $k => $v) {
        $setStmt->execute([$k, $v]);
    }

    if ($isNewDb) {
        $categories = [
            ['Tips Bisnis', 'tips-bisnis'],
            ['Strategi Digital', 'strategi-digital'],
            ['Studi Kasus', 'studi-kasus'],
        ];
        $catStmt = $pdo->prepare('INSERT OR IGNORE INTO categories (name, slug) VALUES (?, ?)');
        foreach ($categories as $cat) {
            $catStmt->execute($cat);
        }

        $catMap = [];
        foreach ($pdo->query('SELECT id, slug FROM categories')->fetchAll() as $row) {
            $catMap[$row['slug']] = (int) $row['id'];
        }

        $now = date('Y-m-d H:i:s');
        $yesterday = date('Y-m-d H:i:s', strtotime('-2 days'));
        $lastWeek = date('Y-m-d H:i:s', strtotime('-6 days'));

        $seedArticles = [
            [
                'category_id'      => $catMap['strategi-digital'] ?? null,
                'title'            => '5 Alasan Website Company Profile Masih Penting di Era Media Sosial',
                'slug'             => '5-alasan-website-company-profile-penting',
                'excerpt'          => 'Media sosial membantu jangkauan, tetapi website company profile adalah rumah resmi yang membangun kepercayaan calon klien korporat maupun ritel.',
                'content'          => "Banyak pemilik bisnis merasa cukup hanya mengandalkan akun media sosial. Padahal, saat calon pelanggan serius ingin bekerja sama, hal pertama yang mereka lakukan adalah mencari nama bisnis Anda di Google.

Website company profile yang rapi memberi kesan profesional, menampilkan layanan secara terstruktur, dan menjadi aset milik Anda sendiri yang tidak terpengaruh perubahan algoritma.

Selain itu, website memungkinkan Anda memasang pengukuran konversi seperti Google Tag Manager dan Google Analytics sehingga setiap klik WhatsApp dan pengiriman formulir bisa dievaluasi dengan jelas.",
                'status'           => 'published',
                'meta_title'       => '5 Alasan Website Company Profile Penting untuk Bisnis',
                'meta_description' => 'Pelajari mengapa website company profile tetap menjadi fondasi kepercayaan bisnis dan sumber prospek jangka panjang di era media sosial.',
                'published_at'     => $now,
            ],
            [
                'category_id'      => $catMap['tips-bisnis'] ?? null,
                'title'            => 'Cara Mengukur Efektivitas Tombol WhatsApp dan Form Kontak di Website',
                'slug'             => 'cara-mengukur-efektivitas-tombol-whatsapp-dan-form-kontak',
                'excerpt'          => 'Jangan hanya menebak dari mana pelanggan datang. Pelajari cara melacak klik WhatsApp dan lead form kontak dengan rapi.',
                'content'          => "Salah satu tantangan terbesar pemilik bisnis adalah mengetahui apakah trafik website benar-benar menghasilkan calon pembeli.

Dengan struktur pelacakan yang tepat—seperti event dataLayer untuk klik tombol WhatsApp dan pengiriman form kontak—Anda dapat melihat halaman mana yang paling sering menghasilkan prospek.

Starter website ini sudah dilengkapi event dataLayer bawaan sehingga Anda tinggal menghubungkannya ke Google Tag Manager melalui menu Pengaturan di Admin Panel.",
                'status'           => 'published',
                'meta_title'       => 'Cara Melacak Klik WhatsApp & Form Kontak di Website',
                'meta_description' => 'Panduan sederhana memahami pelacakan tombol WhatsApp dan form kontak untuk mengukur efektivitas promosi website bisnis Anda.',
                'published_at'     => $yesterday,
            ],
            [
                'category_id'      => $catMap['studi-kasus'] ?? null,
                'title'            => 'Langkah Praktis Menyiapkan Konten SEO agar Bisnis Mudah Ditemukan di Google',
                'slug'             => 'langkah-praktis-menyiapkan-konten-seo-bisnis',
                'excerpt'          => 'Mulai dari riset pertanyaan pelanggan, menulis artikel yang jelas, hingga mengisi Meta Title dan Meta Description secara tepat.',
                'content'          => "SEO tidak harus rumit. Kuncinya adalah menjawab pertanyaan yang paling sering diajukan oleh calon pelanggan Anda secara jelas dan jujur.

Setiap kali Anda menulis artikel baru di Admin Panel, manfaatkan kotak SEO untuk mengisi Meta Title (maksimal sekitar 60 karakter) dan Meta Description (maksimal sekitar 155 karakter) yang menarik untuk diklik.

Konsistensi menerbitkan 2 hingga 4 artikel berkualitas per bulan sudah cukup untuk membangun fondasi trafik organik bisnis Anda.",
                'status'           => 'published',
                'meta_title'       => 'Langkah Praktis Menyiapkan Konten SEO untuk Pemula',
                'meta_description' => 'Cara sederhana menyusun artikel bisnis, Meta Title, dan Meta Description agar website company profile mudah ditemukan di Google.',
                'published_at'     => $lastWeek,
            ],
        ];

        $artStmt = $pdo->prepare("
            INSERT INTO articles (category_id, title, slug, excerpt, content, status, meta_title, meta_description, published_at, created_at, updated_at)
            VALUES (:category_id, :title, :slug, :excerpt, :content, :status, :meta_title, :meta_description, :published_at, :published_at, :published_at)
        ");
        foreach ($seedArticles as $art) {
            $artStmt->execute($art);
        }

        $msgStmt = $pdo->prepare('INSERT INTO contact_messages (name, contact, message, is_read) VALUES (?, ?, ?, 0)');
        $msgStmt->execute([
            'Budi Santoso (Contoh Pesan)',
            '0812-3456-7890 / budi@contohbisnis.id',
            'Halo tim, saya tertarik berdiskusi mengenai paket layanan perusahaan Anda. Mohon info jadwal konsultasi minggu ini. Terima kasih!',
        ]);
    }
}
