<?php
/**
 * BusinessDoctor — corrections applied to every page's JSON-LD before it is printed
 * (schema audit, January 2027). Only known-wrong values are replaced, so anything
 * else edited in the admin Schema Manager is kept.
 */

declare(strict_types=1);

const BD_SCHEMA_BASE = 'https://jeet.businesdoctor.com';

const BD_SERVICE_TYPES = [
    'seo-services-in-india' => 'Search Engine Optimization',
    'smo-company-in-india' => 'Social Media Optimization',
    'google-business-profile-company-in-india' => 'Google Business Profile Management',
    'ppc-company-in-india' => 'PPC Advertising',
    'ecommerce-management-company-in-india' => 'Ecommerce Management',
    'graphic-design-company-in-india' => 'Graphic Design',
    'social-media-marketing-company-in-india' => 'Social Media Marketing',
    'product-photography-company-in-india' => 'Product Photography',
    'video-editing-company-in-india' => 'Video Editing',
    'web-development-company-in-india' => 'Web Development',
];

const BD_ORG_DESCRIPTION = 'BusinessDoctor is a digital marketing company in India that provides SEO, PPC, social media marketing, website development and graphic design services to help businesses grow.';

/** One spelling of the company name, the real phone number, no placeholder social profiles. */
function bdCleanSchemaValues(array $node): array
{
    foreach ($node as $key => $value) {
        if ($key === 'sameAs') {
            $links = array_values(array_filter((array) $value, static fn($url): bool => !preg_match('#(linkedin\.com/company|twitter\.com|github\.com)/businessdoctor/?$#i', (string) $url)));
            if ($links) {
                $node[$key] = $links;
            } else {
                unset($node[$key]);
            }
        } elseif (is_array($value)) {
            $node[$key] = bdCleanSchemaValues($value);
        } elseif ($key === 'telephone' && str_contains((string) $value, '492-3628')) {
            $node[$key] = APP_PHONE;
        } elseif (in_array($key, ['name', 'legalName', 'headline'], true)) {
            $node[$key] = str_replace(['BusinesDoctor', 'Business Doctor'], 'BusinessDoctor', (string) $value);
        }
    }
    return $node;
}

/** Returns the corrected entity, or null when it should not be on this page. */
function bdFixSchema(array $schema, string $pageKey, array $context): ?array
{
    $type = $schema['@type'] ?? '';

    // Ratings and reviews in schema must be visible on the page; these were not
    if ($type === 'Review') {
        return null;
    }
    unset($schema['aggregateRating'], $schema['review']);

    $wrongForPage = [
        'about' => ['Service', 'WebPage'],
        'contact' => ['WebPage'],
        'case-studies' => ['Service', 'WebPage'],
        'services' => ['ProfessionalService', 'Service'],
        'insight-detail' => ['Blog'],
    ];
    if (in_array($type, $wrongForPage[$pageKey] ?? [], true)) {
        return null;
    }

    $schema = bdCleanSchemaValues($schema);

    // Breadcrumb "Services" step is shown as plain text: name only, no link
    if ($type === 'BreadcrumbList') {
        foreach ($schema['itemListElement'] ?? [] as $i => $crumb) {
            if (($crumb['name'] ?? '') === 'Services Portfolio') {
                $schema['itemListElement'][$i]['name'] = 'Services';
                unset($schema['itemListElement'][$i]['item']);
            }
        }
    }

    if ($type === 'Organization') {
        $schema['sameAs'] = array_values(array_unique(array_merge(array_values(APP_SOCIAL_PROFILES), $schema['sameAs'] ?? [])));
    }

    if ($type === 'Organization' && str_contains($schema['description'] ?? '', 'enterprise digital transformation')) {
        $schema['description'] = BD_ORG_DESCRIPTION;
    }

    if ($type === 'AboutPage' && !empty($GLOBALS['pageDescription'])) {
        $schema['description'] = str_replace(['Business Doctor', ' ,'], ['BusinessDoctor', ','], $GLOBALS['pageDescription']);
    }

    if ($type === 'Service' && $pageKey === 'service-detail') {
        $page = basename((string) parse_url($schema['url'] ?? '', PHP_URL_PATH));
        if (isset(BD_SERVICE_TYPES[$page])) {
            $schema['serviceType'] = BD_SERVICE_TYPES[$page];
        }
        $schema['name'] = str_replace(' In ', ' in ', ucwords($schema['name'] ?? ''));
    }

    // Home page service list: link straight to /service/..., the old root URLs redirect
    if ($pageKey === 'home' && isset($schema['hasOfferCatalog']['itemListElement'])) {
        foreach ($schema['hasOfferCatalog']['itemListElement'] as &$offer) {
            if (isset($offer['itemOffered']['url'])) {
                $offer['itemOffered']['url'] = preg_replace('#\.com/(?!service/)([a-z-]+-in-india)/?$#', '.com/service/$1', $offer['itemOffered']['url']);
            }
        }
        unset($offer);
    }

    // Blog headline matches the visible H1
    if ($type === 'BlogPosting' && $pageKey === 'insight-detail' && !empty($context['title'])) {
        $schema['headline'] = $context['title'];
    }

    return $schema;
}

/** Entities a page needs that are not stored in the database. */
function bdExtraSchemas(string $pageKey): array
{
    $base = BD_SCHEMA_BASE;
    $orgRef = ['@id' => $base . '/#organization'];
    $extra = [];

    if ($pageKey === 'home') {
        $extra[] = ['@type' => 'WebSite', '@id' => $base . '/#website', 'url' => $base . '/', 'name' => APP_NAME, 'publisher' => $orgRef];
    }

    if ($pageKey === 'services') {
        $offers = [];
        foreach (getPracticeAreas() as $slug => $practice) {
            $offers[] = ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $practice['name'], 'url' => $base . '/service/' . getServicePageName((string) $slug)]];
        }
        $url = $base . '/service/digital-marketing-company-in-india';
        $extra[] = [
            '@type' => 'Service', '@id' => $url . '#service', 'name' => 'Digital Marketing Services in India',
            'serviceType' => 'Digital Marketing', 'url' => $url, 'provider' => $orgRef, 'areaServed' => ['@type' => 'Country', 'name' => 'India'],
            'hasOfferCatalog' => ['@type' => 'OfferCatalog', 'name' => 'Digital Marketing Services', 'itemListElement' => $offers],
        ];
    }

    if ($pageKey === 'case-studies') {
        $items = [];
        try {
            $rows = Database::getConnection()->query("SELECT slug, title FROM case_studies WHERE status = 'published' AND is_deleted = 0 ORDER BY sort_order ASC, id DESC")->fetchAll();
            foreach ($rows as $i => $row) {
                $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $row['title'], 'url' => $base . '/case-studies/' . rawurlencode($row['slug'])];
            }
        } catch (Throwable $e) {
            error_log('[SCHEMA] ' . $e->getMessage());
        }
        $extra[] = ['@type' => 'CollectionPage', '@id' => $base . '/case-studies#collectionpage', 'url' => $base . '/case-studies', 'name' => 'Case Studies', 'about' => $orgRef];
        if ($items) {
            $extra[] = ['@type' => 'ItemList', '@id' => $base . '/case-studies#itemlist', 'itemListElement' => $items];
        }
    }

    if ($pageKey === 'testimonials') {
        $url = $base . '/testimonials';
        $extra[] = ['@type' => 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => 'Client Testimonials', 'about' => $orgRef];
        $extra[] = ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $base . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Client Testimonials', 'item' => $url],
        ]];
    }

    return array_map(static fn(array $schema): array => ['@context' => 'https://schema.org'] + $schema, $extra);
}

/**
 * Validators fold an entity that others point to by @id into the pointing item. Nested mentions of
 * the company are written out without the @id, so Organization is listed as its own item.
 */
function bdInlineOrganization(array $node): array
{
    foreach ($node as $key => $value) {
        if (!is_array($value)) {
            continue;
        }
        if (str_ends_with((string) ($value['@id'] ?? ''), '/#organization')) {
            $node[$key] = ['@type' => 'Organization', 'name' => APP_NAME, 'url' => BD_SCHEMA_BASE . '/',
                'logo' => ['@type' => 'ImageObject', 'url' => BD_SCHEMA_BASE . '/assets/img/bdr_logo_transparent.png']];
        } else {
            $node[$key] = bdInlineOrganization($value);
        }
    }
    return $node;
}

function bdSchemaScript(array $schema): string
{
    $schema = bdInlineOrganization($schema);
    return '<script type="application/ld+json">' . "\n"
        . json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
        . "\n  </script>";
}

/** Runs every JSON-LD block of the rendered output through the corrections and adds the missing ones. */
function bdApplySchemaFixes(string $output, string $pageKey, array $context): string
{
    $output = (string) preg_replace_callback(
        '#<script type="application/ld\+json">(.*?)</script>#s',
        static function (array $match) use ($pageKey, $context): string {
            $schema = json_decode($match[1], true);
            if (!is_array($schema)) {
                return $match[0];
            }
            $schema = bdFixSchema($schema, $pageKey, $context);
            return $schema === null ? '' : bdSchemaScript($schema);
        },
        $output
    );

    foreach (bdExtraSchemas($pageKey) as $schema) {
        $output .= "\n  " . bdSchemaScript($schema) . "\n";
    }

    // drop the HTML comments that labelled removed blocks
    return (string) preg_replace('#[ \t]*<!-- [^>]*JSON-LD[^>]*-->\n(?=[ \t]*\n)#', '', $output);
}
