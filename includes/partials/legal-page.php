<?php
/** Shared layout for legal pages. Expects $legalTitle and $legalSections (heading => paragraphs). */
$pageTitle = $legalTitle . ' — BusinessDoctor';
$pageDescription = $legalTitle . ' for the BusinessDoctor website.';
require_once __DIR__ . '/../header.php';
?>
<section class="section" style="max-width: 860px; margin: 0 auto; padding-inline: 20px;">
  <h1 class="page-title"><?= e($legalTitle) ?></h1>
  <?php foreach ($legalSections as $heading => $paragraphs): ?>
    <h2 style="margin-top: 32px; font-size: 1.35rem;"><?= e($heading) ?></h2>
    <?php foreach ($paragraphs as $paragraph): ?>
      <p style="line-height: 1.75;"><?= e($paragraph) ?></p>
    <?php endforeach; ?>
  <?php endforeach; ?>
  <p style="margin-top: 32px; line-height: 1.75;">
    <?= e(APP_LEGAL_NAME) ?>, <?= e(APP_HEADQUARTERS) ?>.
    Email <a href="mailto:<?= e(APP_EMAIL) ?>"><?= e(APP_EMAIL) ?></a> or call <a href="tel:<?= e(APP_CALL_NUMBER) ?>"><?= e(APP_PHONE) ?></a>.
  </p>
</section>
<?php require_once __DIR__ . '/../footer.php'; ?>
