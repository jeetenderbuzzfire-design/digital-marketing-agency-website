<?php
/**
 * BusinessDoctor — Client Testimonials page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/testimonials.php';

$pageTitle = 'Client Testimonials — BusinessDoctor';
$pageDescription = 'What clients say about working with BusinessDoctor.';
$bodyPage = 'testimonials';
$schemaPageKey = 'testimonials';

require_once __DIR__ . '/includes/header.php';

$testimonialPage = 'testimonials';
$hasReviews = (bool) array_filter(getPublishedTestimonials(), static fn(array $row): bool => testimonialShowsOn($row, 'testimonials'));
if ($hasReviews) {
    require __DIR__ . '/includes/partials/testimonials.php';
} else {
    echo '<section class="section"><h1>Client Testimonials</h1><p>Client reviews will appear here soon.</p></section>';
}

require_once __DIR__ . '/includes/footer.php';
