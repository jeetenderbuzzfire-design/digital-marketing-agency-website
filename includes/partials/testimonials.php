<?php
/**
 * "Our clients say" block. Set $testimonialPage (a key from testimonialPages()) before including.
 * The testimonials page shows a grid, every other page a slider. Renders nothing if no review is assigned.
 */

require_once __DIR__ . '/../testimonials.php';

$testimonialPage = $testimonialPage ?? 'home';
$testimonialGrid = $testimonialPage === 'testimonials';
$allTestimonials = getPublishedTestimonials();
$testimonials = array_filter($allTestimonials, static fn(array $row): bool => testimonialShowsOn($row, $testimonialPage));
if (empty($testimonials)) {
    return;
}
$testimonialSummary = getTestimonialSettings(Database::getConnection());
$testimonialCount = $testimonialSummary['count'] !== '' ? $testimonialSummary['count'] : (string) count($allTestimonials);
$testimonialAvg = $testimonialSummary['rating'] !== ''
    ? (float) $testimonialSummary['rating']
    : array_sum(array_column($allTestimonials, 'rating')) / count($allTestimonials);
$testimonialLink = $testimonialSummary['link'];
if ($testimonialLink === '' && !$testimonialGrid
    && array_filter($allTestimonials, static fn(array $row): bool => testimonialShowsOn($row, 'testimonials'))) {
    $testimonialLink = appUrl('testimonials');
}
?>
<link rel="stylesheet" href="<?= e(getAssetUrl('assets/css/testimonials.css')) ?>?v=<?= (int) @filemtime(__DIR__ . '/../../assets/css/testimonials.css') ?>">
<section class="section bd-testimonials<?= $testimonialGrid ? ' bd-testimonials--grid' : '' ?>" id="testimonials" aria-labelledby="testimonialsTitle">
  <div class="bd-testimonials__head">
    <<?= $testimonialGrid ? 'h1' : 'h2' ?> class="bd-testimonials__title" id="testimonialsTitle">Our clients say</<?= $testimonialGrid ? 'h1' : 'h2' ?>>
    <div class="bd-testimonials__score">
      <p class="bd-testimonials__avg"><strong><?= number_format($testimonialAvg, 1) ?></strong><span>/5</span></p>
      <div>
        <?= testimonialStars($testimonialAvg) ?>
        <p>Rated <b><?= number_format($testimonialAvg, 1) ?> out of 5</b> from
          <b><?= e($testimonialCount) ?> client <?= $testimonialCount === '1' ? 'review' : 'reviews' ?></b><?= $testimonialSummary['sources'] !== '' ? ' across ' . e($testimonialSummary['sources']) : '' ?>.
          <?php if ($testimonialLink !== '' && !$testimonialGrid): ?>
            <a class="bd-testimonials__more" href="<?= e($testimonialLink) ?>">Read all client testimonials</a>
          <?php endif; ?>
        </p>
      </div>
    </div>
  </div>

  <div class="bd-testimonials__track" tabindex="0">
    <?php foreach ($testimonials as $t): ?>
      <figure class="bd-testimonial">
        <div class="bd-testimonial__top">
          <?php if (!empty($t['logo_path'])): ?>
            <img src="<?= e(getAssetUrl($t['logo_path'])) ?>" alt="<?= e($t['company'] ?: $t['client_name']) ?>" loading="lazy">
          <?php else: ?>
            <span class="bd-testimonial__company"><?= e($t['company']) ?></span>
          <?php endif; ?>
          <div class="bd-testimonial__rating">
            <?= testimonialStars((float) $t['rating']) ?>
            <small><?= number_format((float) $t['rating'], 1) ?> / 5</small>
          </div>
        </div>
        <blockquote><?= nl2br(e($t['review'])) ?></blockquote>
        <figcaption>
          <strong><?= e($t['client_name']) ?></strong>
          <span><?= e(implode(', ', array_filter([$t['designation'], $t['company']]))) ?></span>
        </figcaption>
      </figure>
    <?php endforeach; ?>
  </div>

  <div class="bd-testimonials__nav">
    <button type="button" data-dir="-1" aria-label="Previous reviews">&larr;</button>
    <button type="button" data-dir="1" aria-label="Next reviews">&rarr;</button>
  </div>
</section>
<script>
  (function () {
    var root = document.getElementById('testimonials');
    var track = root.querySelector('.bd-testimonials__track');
    var nav = root.querySelector('.bd-testimonials__nav');
    function toggle() { nav.hidden = track.scrollWidth <= track.clientWidth + 2; }
    nav.addEventListener('click', function (event) {
      var button = event.target.closest('button');
      if (!button) return;
      var card = track.firstElementChild;
      track.scrollBy({ left: Number(button.dataset.dir) * (card.offsetWidth + 18), behavior: 'smooth' });
    });
    window.addEventListener('resize', toggle);
    toggle();
  })();
</script>
