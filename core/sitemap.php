<?php
declare(strict_types=1);

function render_sitemap_xml(): void
{
    header('Content-Type: application/xml; charset=UTF-8');

    $articles = db()->query("
        SELECT slug, COALESCE(updated_at, published_at, created_at) AS lastmod
        FROM articles
        WHERE status = 'published'
        ORDER BY COALESCE(published_at, created_at) DESC
    ")->fetchAll();

    $today = date('Y-m-d');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    $staticPages = [
        ['loc' => site_url('/'), 'lastmod' => $today, 'priority' => '1.0'],
        ['loc' => site_url('/artikel'), 'lastmod' => $today, 'priority' => '0.8'],
        ['loc' => site_url('/kontak'), 'lastmod' => $today, 'priority' => '0.7'],
    ];

    foreach ($staticPages as $page) {
        echo "  <url>\n";
        echo '    <loc>' . e($page['loc']) . "</loc>\n";
        echo '    <lastmod>' . e($page['lastmod']) . "</lastmod>\n";
        echo '    <priority>' . e($page['priority']) . "</priority>\n";
        echo "  </url>\n";
    }

    foreach ($articles as $art) {
        $lastmod = date('Y-m-d', strtotime((string) ($art['lastmod'] ?: 'now')));
        echo "  <url>\n";
        echo '    <loc>' . e(site_url('/artikel/' . $art['slug'])) . "</loc>\n";
        echo '    <lastmod>' . e($lastmod) . "</lastmod>\n";
        echo "    <priority>0.6</priority>\n";
        echo "  </url>\n";
    }

    echo "</urlset>\n";
}

function render_robots_txt(): void
{
    header('Content-Type: text/plain; charset=UTF-8');
    echo "User-agent: *\n";
    echo "Allow: /\n";
    echo "Disallow: /admin/\n";
    echo "Disallow: /storage/\n";
    echo "Disallow: /core/\n";
    echo "\n";
    echo 'Sitemap: ' . site_url('/sitemap.xml') . "\n";
}
