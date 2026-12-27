<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';

// Tangani sitemap.xml dan robots.txt
$specialRoute = $_GET['route'] ?? '';
$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// Normalisasi jika website berjalan di subfolder
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($requestPath, $scriptDir)) {
    $requestPath = substr($requestPath, strlen($scriptDir)) ?: '/';
}
$requestPath = '/' . trim($requestPath, '/');

if ($specialRoute === 'sitemap' || $requestPath === '/sitemap.xml') {
    render_sitemap_xml();
    exit;
}

if ($specialRoute === 'robots' || $requestPath === '/robots.txt') {
    render_robots_txt();
    exit;
}

// Tangani POST form kontak dari halaman mana pun (beranda atau /kontak)
$contactResult = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['form_action'] ?? '') === 'contact_submit') {
    $contactResult = handle_contact_submission();
    if ($contactResult['ok']) {
        $redirectTo = input_string($_POST, 'redirect_to');
        if (!is_safe_redirect_path($redirectTo)) {
            $redirectTo = url_path('/kontak');
        }
        header('Location: ' . $redirectTo);
        exit;
    }
}

// Fallback query string (?page=artikel&slug=...) jika server tanpa rewrite
$pageParam = $_GET['page'] ?? '';
if ($pageParam === 'artikel') {
    $slugParam = input_string($_GET, 'slug');
    $requestPath = $slugParam !== '' ? '/artikel/' . $slugParam : '/artikel';
} elseif ($pageParam === 'kontak') {
    $requestPath = '/kontak';
}

$settings = get_all_settings();

// Routing halaman publik
if ($requestPath === '/' || $requestPath === '/index.php') {
    $latestArticles = db()->query("
        SELECT a.*, c.name AS category_name, c.slug AS category_slug
        FROM articles a
        LEFT JOIN categories c ON c.id = a.category_id
        WHERE a.status = 'published'
        ORDER BY COALESCE(a.published_at, a.created_at) DESC
        LIMIT 3
    ")->fetchAll();

    $seo = build_page_seo([
        'page_type'   => 'home',
        'title'       => $settings['site_name'] . ($settings['site_tagline'] !== '' ? ' — ' . $settings['site_tagline'] : ''),
        'description' => $settings['meta_description'],
        'path'        => '/',
        'schema_type' => 'organization',
    ]);

    require __DIR__ . '/frontend/home.php';
    exit;
}

if ($requestPath === '/artikel') {
    $activeCategorySlug = input_string($_GET, 'kategori');
    $categories = db()->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

    if ($activeCategorySlug !== '') {
        $stmt = db()->prepare("
            SELECT a.*, c.name AS category_name, c.slug AS category_slug
            FROM articles a
            INNER JOIN categories c ON c.id = a.category_id
            WHERE a.status = 'published' AND c.slug = ?
            ORDER BY COALESCE(a.published_at, a.created_at) DESC
        ");
        $stmt->execute([$activeCategorySlug]);
        $articles = $stmt->fetchAll();
    } else {
        $articles = db()->query("
            SELECT a.*, c.name AS category_name, c.slug AS category_slug
            FROM articles a
            LEFT JOIN categories c ON c.id = a.category_id
            WHERE a.status = 'published'
            ORDER BY COALESCE(a.published_at, a.created_at) DESC
        ")->fetchAll();
    }

    $seo = build_page_seo([
        'page_type'   => 'article_list',
        'title'       => 'Artikel & Insight — ' . $settings['site_name'],
        'description' => 'Kumpulan artikel, panduan praktis, dan wawasan terbaru dari ' . $settings['site_name'] . '.',
        'path'        => '/artikel',
    ]);

    require __DIR__ . '/frontend/articles.php';
    exit;
}

if (preg_match('#^/artikel/([a-zA-Z0-9\-_]+)$#', $requestPath, $matches)) {
    $slug = $matches[1];
    $stmt = db()->prepare("
        SELECT a.*, c.name AS category_name, c.slug AS category_slug
        FROM articles a
        LEFT JOIN categories c ON c.id = a.category_id
        WHERE a.slug = ? AND a.status = 'published'
        LIMIT 1
    ");
    $stmt->execute([$slug]);
    $article = $stmt->fetch();

    if (!$article) {
        http_response_code(404);
        $seo = build_page_seo([
            'page_type'   => 'not_found',
            'title'       => 'Artikel Tidak Ditemukan — ' . $settings['site_name'],
            'description' => 'Maaf, artikel yang Anda cari tidak tersedia.',
            'path'        => $requestPath,
        ]);
        require __DIR__ . '/frontend/404.php';
        exit;
    }

    $relStmt = db()->prepare("
        SELECT a.*, c.name AS category_name
        FROM articles a
        LEFT JOIN categories c ON c.id = a.category_id
        WHERE a.status = 'published' AND a.id != ?
        ORDER BY COALESCE(a.published_at, a.created_at) DESC
        LIMIT 3
    ");
    $relStmt->execute([$article['id']]);
    $relatedArticles = $relStmt->fetchAll();

    $metaTitle = trim((string) ($article['meta_title'] ?? '')) !== ''
        ? $article['meta_title']
        : $article['title'] . ' — ' . $settings['site_name'];
    $metaDesc = trim((string) ($article['meta_description'] ?? '')) !== ''
        ? $article['meta_description']
        : ($article['excerpt'] ?: article_snippet((string) $article['content'], 155));

    $seo = build_page_seo([
        'page_type'        => 'article_detail',
        'title'            => $metaTitle,
        'description'      => $metaDesc,
        'path'             => '/artikel/' . $article['slug'],
        'og_type'          => 'article',
        'og_image'         => !empty($article['featured_image']) ? site_url('/' . ltrim((string) $article['featured_image'], '/')) : '',
        'schema_type'      => 'article',
        'article'          => $article,
        'article_category' => $article['category_name'] ?? 'Umum',
        'article_slug'     => $article['slug'],
        'article_title'    => $article['title'],
    ]);

    require __DIR__ . '/frontend/article-detail.php';
    exit;
}

if ($requestPath === '/kontak') {
    $seo = build_page_seo([
        'page_type'   => 'contact',
        'title'       => 'Hubungi Kami — ' . $settings['site_name'],
        'description' => 'Konsultasikan kebutuhan bisnis Anda bersama tim ' . $settings['site_name'] . ' melalui form kontak atau WhatsApp.',
        'path'        => '/kontak',
    ]);

    require __DIR__ . '/frontend/contact.php';
    exit;
}

// 404 Not Found
http_response_code(404);
$seo = build_page_seo([
    'page_type'   => 'not_found',
    'title'       => 'Halaman Tidak Ditemukan — ' . $settings['site_name'],
    'description' => 'Halaman yang Anda cari tidak ditemukan.',
    'path'        => $requestPath,
]);
require __DIR__ . '/frontend/404.php';
