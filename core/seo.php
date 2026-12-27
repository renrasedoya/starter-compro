<?php
declare(strict_types=1);

function current_canonical_url(string $overridePath = ''): string
{
    if ($overridePath !== '') {
        return site_url($overridePath);
    }
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base)) ?: '/';
    }
    return site_url($path);
}

function build_page_seo(array $opts): array
{
    $settings = get_all_settings();
    $siteName = $settings['site_name'] ?? 'Company Profile';
    $title = (string) ($opts['title'] ?? $siteName);
    $description = trim((string) ($opts['description'] ?? ($settings['meta_description'] ?? '')));
    $canonical = current_canonical_url((string) ($opts['path'] ?? ''));
    $pageType = (string) ($opts['page_type'] ?? 'page');
    $ogType = (string) ($opts['og_type'] ?? 'website');
    $ogImage = (string) ($opts['og_image'] ?? '');
    $fallbackImage = ($settings['default_og_image'] ?? '') ?: ($settings['site_logo'] ?? '');
    if ($ogImage === '' && $fallbackImage !== '') {
        $ogImage = site_url('/' . ltrim($fallbackImage, '/'));
    }

    // JSON-LD Schema otomatis
    $jsonLd = null;
    $schemaType = (string) ($opts['schema_type'] ?? '');
    if ($schemaType === 'organization') {
        $org = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Organization',
            'name'        => $siteName,
            'url'         => site_url('/'),
            'description' => $description,
        ];
        if (!empty($settings['site_logo'])) {
            $org['logo'] = site_url('/' . ltrim((string) $settings['site_logo'], '/'));
        }
        if (!empty($settings['contact_email'])) {
            $org['email'] = $settings['contact_email'];
        }
        if (!empty($settings['whatsapp_number'])) {
            $org['telephone'] = '+' . normalize_whatsapp((string) $settings['whatsapp_number']);
        }
        if (!empty($settings['contact_address'])) {
            $org['address'] = [
                '@type'         => 'PostalAddress',
                'streetAddress' => $settings['contact_address'],
                'addressCountry'=> 'ID',
            ];
        }
        $jsonLd = $org;
    } elseif ($schemaType === 'article' && !empty($opts['article']) && is_array($opts['article'])) {
        $art = $opts['article'];
        $schema = [
            '@context'         => 'https://schema.org',
            '@type'            => 'Article',
            'headline'         => (string) ($art['title'] ?? $title),
            'description'      => $description,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id'   => $canonical,
            ],
            'author'           => [
                '@type' => 'Organization',
                'name'  => $siteName,
            ],
            'publisher'        => [
                '@type' => 'Organization',
                'name'  => $siteName,
            ],
            'datePublished'    => date('c', strtotime((string) ($art['published_at'] ?? $art['created_at'] ?? 'now'))),
            'dateModified'     => date('c', strtotime((string) ($art['updated_at'] ?? $art['created_at'] ?? 'now'))),
        ];
        if (!empty($art['featured_image'])) {
            $schema['image'] = [site_url('/' . ltrim((string) $art['featured_image'], '/'))];
        }
        if (!empty($art['category_name'])) {
            $schema['articleSection'] = (string) $art['category_name'];
        }
        $jsonLd = $schema;
    }

    // Core GTM dataLayer payload
    $dataLayer = [
        'event'      => 'page_context',
        'page_type'  => $pageType,
        'page_title' => $title,
    ];
    if ($pageType === 'article_detail') {
        $dataLayer['article_category'] = (string) ($opts['article_category'] ?? 'Umum');
        $dataLayer['article_slug'] = (string) ($opts['article_slug'] ?? '');
        $dataLayer['article_title'] = (string) ($opts['article_title'] ?? $title);
    }

    return [
        'title'       => $title,
        'description' => $description,
        'canonical'   => $canonical,
        'og_type'     => $ogType,
        'og_image'    => $ogImage,
        'site_name'   => $siteName,
        'json_ld'     => $jsonLd,
        'data_layer'  => $dataLayer,
    ];
}

function render_head_hooks(array $seo): void
{
    $settings = get_all_settings();
    $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;

    echo '<title>' . e($seo['title'] ?? '') . "</title>\n";
    if (!empty($seo['description'])) {
        echo '    <meta name="description" content="' . e($seo['description']) . '">' . "\n";
    }
    if (!empty($seo['canonical'])) {
        echo '    <link rel="canonical" href="' . e($seo['canonical']) . '">' . "\n";
    }

    // Open Graph dasar
    echo '    <meta property="og:title" content="' . e($seo['title'] ?? '') . '">' . "\n";
    if (!empty($seo['description'])) {
        echo '    <meta property="og:description" content="' . e($seo['description']) . '">' . "\n";
    }
    echo '    <meta property="og:type" content="' . e($seo['og_type'] ?? 'website') . '">' . "\n";
    if (!empty($seo['canonical'])) {
        echo '    <meta property="og:url" content="' . e($seo['canonical']) . '">' . "\n";
    }
    echo '    <meta property="og:site_name" content="' . e($seo['site_name'] ?? '') . '">' . "\n";
    if (!empty($seo['og_image'])) {
        echo '    <meta property="og:image" content="' . e($seo['og_image']) . '">' . "\n";
    }

    // JSON-LD Schema otomatis
    if (!empty($seo['json_ld'])) {
        echo '    <script type="application/ld+json">' . json_encode($seo['json_ld'], $jsonFlags) . "</script>\n";
    }

    // Core GTM dataLayer (siap untuk kelas GTM & GA4)
    echo "    <script>\n";
    echo "      window.dataLayer = window.dataLayer || [];\n";
    if (!empty($seo['data_layer'])) {
        echo '      window.dataLayer.push(' . json_encode($seo['data_layer'], $jsonFlags) . ");\n";
    }
    echo "    </script>\n";

    // Header Scripts dari Admin Settings (misal: GTM <head>, Meta Pixel, GA4)
    $headerScripts = trim((string) ($settings['header_scripts'] ?? ''));
    if ($headerScripts !== '') {
        echo "    <!-- Custom Header Scripts -->\n";
        echo $headerScripts . "\n";
    }
}

function render_body_hooks(): void
{
    $settings = get_all_settings();
    $bodyScripts = trim((string) ($settings['body_scripts'] ?? ''));
    if ($bodyScripts !== '') {
        echo "<!-- Custom Body Scripts -->\n";
        echo $bodyScripts . "\n";
    }
}

function render_footer_hooks(): void
{
    // Helper pelacakan klik CTA & WhatsApp otomatis via atribut data-cta
    echo <<<'HTML'
<script>
(function () {
  window.dataLayer = window.dataLayer || [];
  document.addEventListener('click', function (e) {
    var el = e.target && e.target.closest ? e.target.closest('[data-cta]') : null;
    if (!el) return;
    var ctaType = el.getAttribute('data-cta') || 'cta';
    var ctaLabel = el.getAttribute('data-cta-label') || (el.textContent || '').trim().slice(0, 80);
    var ctaLocation = el.getAttribute('data-cta-location') || 'page';
    var linkUrl = el.getAttribute('href') || '';
    if (ctaType === 'whatsapp') {
      window.dataLayer.push({
        event: 'whatsapp_click',
        cta_type: ctaType,
        cta_label: ctaLabel,
        cta_location: ctaLocation,
        link_url: linkUrl
      });
    }
    window.dataLayer.push({
      event: 'cta_click',
      cta_type: ctaType,
      cta_label: ctaLabel,
      cta_location: ctaLocation,
      link_url: linkUrl
    });
  });
})();
</script>

HTML;

    // Footer Scripts dari Admin Settings
    $settings = get_all_settings();
    $footerScripts = trim((string) ($settings['footer_scripts'] ?? ''));
    if ($footerScripts !== '') {
        echo "<!-- Custom Footer Scripts -->\n";
        echo $footerScripts . "\n";
    }

    // Lead dari form kontak: sekali pakai, dan paling akhir supaya kode GTM / Pixel di kotak script mana pun sudah lebih dulu jalan
    if (!empty($_SESSION['datalayer_lead_event'])) {
        echo '<script>window.dataLayer.push(' . json_encode($_SESSION['datalayer_lead_event'], JSON_HEX_TAG) . ");</script>\n";
        unset($_SESSION['datalayer_lead_event']);
    }
}
