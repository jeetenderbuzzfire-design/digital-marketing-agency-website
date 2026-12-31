<?php
/**
 * BusinessDoctor — Client Testimonials data helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/** Creates the testimonials table on first use (MySQL and SQLite). */
function ensureTestimonialsTable(PDO $pdo): void
{
    $id = Database::getDriver() === 'sqlite'
        ? 'INTEGER PRIMARY KEY AUTOINCREMENT'
        : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS testimonials (
            id {$id},
            client_name VARCHAR(150) NOT NULL,
            designation VARCHAR(200) NULL,
            company VARCHAR(150) NULL,
            logo_path VARCHAR(255) NULL,
            review TEXT NOT NULL,
            rating DECIMAL(2,1) NOT NULL DEFAULT 5.0,
            sort_order INT NOT NULL DEFAULT 0,
            is_published INT NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Added later: which pages a testimonial appears on (NULL = all pages)
    try {
        $pdo->query('SELECT pages FROM testimonials LIMIT 0');
    } catch (PDOException $e) {
        $pdo->exec('ALTER TABLE testimonials ADD COLUMN pages TEXT NULL');
    }
}

/** Pages a testimonial can be shown on: key => admin label. */
function testimonialPages(): array
{
    $pages = ['home' => 'Home Page', 'testimonials' => 'Testimonials Page'];
    foreach (glob(dirname(__DIR__) . '/service/*.php') ?: [] as $file) {
        $slug = basename($file, '.php');
        $pages[$slug] = str_replace(['Seo ', 'Ppc ', 'Smo '], ['SEO ', 'PPC ', 'SMO '], ucwords(str_replace('-', ' ', $slug)));
    }
    $pages['other-services'] = 'Other Service Pages';
    return $pages;
}

function testimonialShowsOn(array $row, string $page): bool
{
    return $row['pages'] === null || in_array($page, explode(',', $row['pages']), true);
}

/** Admin overrides for the rating summary; empty values mean "calculate from published reviews". */
function getTestimonialSettings(PDO $pdo): array
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS testimonial_settings (name VARCHAR(50) NOT NULL PRIMARY KEY, value VARCHAR(255) NOT NULL)');
    $saved = $pdo->query('SELECT name, value FROM testimonial_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return array_merge(['rating' => '', 'count' => '', 'sources' => '', 'link' => ''], $saved);
}

/** Published testimonials in display order. Returns [] if the database is unavailable. */
function getPublishedTestimonials(): array
{
    try {
        $pdo = Database::getConnection();
        ensureTestimonialsTable($pdo);
        return $pdo->query('SELECT * FROM testimonials WHERE is_published = 1 ORDER BY sort_order ASC, id DESC')->fetchAll();
    } catch (Exception $e) {
        error_log('[TESTIMONIALS] ' . $e->getMessage());
        return [];
    }
}

/** Five stars filled in proportion to the rating. */
function testimonialStars(float $rating): string
{
    $width = max(0, min(100, $rating * 20));
    return '<span class="bd-stars" role="img" aria-label="' . number_format($rating, 1) . ' out of 5">'
        . '&#9733;&#9733;&#9733;&#9733;&#9733;'
        . '<span style="width:' . $width . '%">&#9733;&#9733;&#9733;&#9733;&#9733;</span></span>';
}
