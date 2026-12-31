<?php
/**
 * BusinessDoctor Admin — Client Testimonials
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/testimonials.php';

ensureTestimonialsTable($pdo);

$errors = [];
$form = [
    'id' => 0, 'client_name' => '', 'designation' => '', 'company' => '', 'logo_path' => '',
    'review' => '', 'rating' => '5.0', 'sort_order' => 0, 'is_published' => 1, 'pages' => null,
];
$pageOptions = testimonialPages();

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM testimonials WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $form = $stmt->fetch() ?: $form;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Security session expired. Please retry.');
        header('Location: testimonials.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'settings') {
        $new = [];
        foreach (['rating', 'count', 'sources', 'link'] as $key) {
            $new[$key] = trim($_POST[$key] ?? '');
        }
        $problem = '';
        if ($new['rating'] !== '' && (!is_numeric($new['rating']) || $new['rating'] < 1 || $new['rating'] > 5)) {
            $problem = 'Overall rating must be between 1 and 5.';
        } elseif ($new['count'] !== '' && !preg_match('/^\d{1,7}\+?$/', $new['count'])) {
            $problem = 'Review count must be a number, for example 250 or 250+.';
        } elseif ($new['link'] !== '' && !preg_match('#^https?://#i', $new['link'])) {
            $problem = 'Link must start with http:// or https://';
        }
        if ($problem === '') {
            getTestimonialSettings($pdo);
            $pdo->exec('DELETE FROM testimonial_settings');
            $insert = $pdo->prepare('INSERT INTO testimonial_settings (name, value) VALUES (?, ?)');
            foreach ($new as $key => $value) {
                $insert->execute([$key, mb_substr($value, 0, 255)]);
            }
            setFlashMessage('success', 'Rating summary saved.');
        } else {
            setFlashMessage('error', $problem);
        }
        header('Location: testimonials.php');
        exit;
    }

    if ($action === 'toggle') {
        $pdo->prepare('UPDATE testimonials SET is_published = 1 - is_published WHERE id = ?')->execute([$id]);
        setFlashMessage('success', 'Testimonial visibility updated.');
        header('Location: testimonials.php');
        exit;
    }

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$id]);
        setFlashMessage('success', 'Testimonial deleted.');
        header('Location: testimonials.php');
        exit;
    }

    if ($action === 'save') {
        $logoPath = '';
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT logo_path FROM testimonials WHERE id = ?');
            $stmt->execute([$id]);
            $logoPath = (string) $stmt->fetchColumn();
        }

        $form = [
            'id' => $id,
            'client_name' => trim($_POST['client_name'] ?? ''),
            'designation' => trim($_POST['designation'] ?? ''),
            'company' => trim($_POST['company'] ?? ''),
            'logo_path' => !empty($_POST['remove_logo']) ? '' : $logoPath,
            'review' => trim($_POST['review'] ?? ''),
            'rating' => (float) ($_POST['rating'] ?? 5),
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'is_published' => !empty($_POST['is_published']) ? 1 : 0,
            'pages' => implode(',', array_intersect(array_keys($pageOptions), (array) ($_POST['pages'] ?? []))),
        ];

        if ($form['client_name'] === '') $errors[] = 'Client name is required.';
        if ($form['review'] === '') $errors[] = 'Review text is required.';
        if ($form['rating'] < 1 || $form['rating'] > 5) $errors[] = 'Rating must be between 1 and 5.';

        $file = $_FILES['logo'] ?? null;
        if (!$errors && $file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = $file['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
            if (!isset($types[$mime]) || $file['size'] > 2 * 1024 * 1024 || @getimagesize($file['tmp_name']) === false) {
                $errors[] = 'Logo must be a JPG, PNG or WebP image up to 2MB.';
            } else {
                $dir = ROOT_PATH . '/assets/uploads';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $name = 'testimonial_' . bin2hex(random_bytes(10)) . '.' . $types[$mime];
                if (move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
                    $form['logo_path'] = 'assets/uploads/' . $name;
                } else {
                    $errors[] = 'Could not save the logo.';
                }
            }
        }

        if (!$errors) {
            $values = [
                $form['client_name'], $form['designation'], $form['company'], $form['logo_path'],
                $form['review'], $form['rating'], $form['sort_order'], $form['is_published'], $form['pages'],
            ];
            if ($id > 0) {
                $pdo->prepare('UPDATE testimonials SET client_name = ?, designation = ?, company = ?, logo_path = ?, review = ?, rating = ?, sort_order = ?, is_published = ?, pages = ? WHERE id = ?')
                    ->execute([...$values, $id]);
            } else {
                $pdo->prepare('INSERT INTO testimonials (client_name, designation, company, logo_path, review, rating, sort_order, is_published, pages) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute($values);
            }
            setFlashMessage('success', 'Testimonial saved.');
            header('Location: testimonials.php');
            exit;
        }
    }
}

$rows = $pdo->query('SELECT * FROM testimonials ORDER BY sort_order ASC, id DESC')->fetchAll();

$summary = getTestimonialSettings($pdo);

$pageTitle = 'Client Testimonials';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($errors): ?>
  <div class="adm-toast error" style="margin-bottom: 1.5rem; max-width: 100%;">
    <div><strong>Notice:</strong> <?= e(implode(' ', $errors)) ?></div>
  </div>
<?php endif; ?>

<div class="admin-card" style="padding: 1.5rem; margin-bottom: 1.5rem;">
  <h2 style="font-size: 1.2rem; color: #fff; margin: 0 0 0.35rem;">Rating Summary</h2>
  <p style="color: var(--adm-text-muted); margin: 0 0 1rem;">The big rating shown above the reviews. Leave a box empty to calculate it from your published reviews. Enter only figures you can show on those platforms.</p>
  <form method="POST" action="testimonials.php">
    <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
    <input type="hidden" name="action" value="settings">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
      <label>Overall Rating<input type="number" name="rating" class="adm-input" min="1" max="5" step="0.1" placeholder="4.8" value="<?= e($summary['rating']) ?>"></label>
      <label>Total Review Count<input type="text" name="count" class="adm-input" maxlength="8" placeholder="250+" value="<?= e($summary['count']) ?>"></label>
      <label>Platforms<input type="text" name="sources" class="adm-input" maxlength="255" placeholder="Clutch, Google and Facebook" value="<?= e($summary['sources']) ?>"></label>
      <label>"Read all testimonials" link<input type="url" name="link" class="adm-input" maxlength="255" placeholder="https://..." value="<?= e($summary['link']) ?>"></label>
    </div>
    <button type="submit" class="btn-adm btn-adm-primary">Save Summary</button>
  </form>
</div>

<div class="admin-card" style="padding: 1.5rem; margin-bottom: 1.5rem;">
  <h2 style="font-size: 1.2rem; color: #fff; margin: 0 0 1rem;"><?= $form['id'] ? 'Edit Testimonial' : 'Add Testimonial' ?></h2>
  <form method="POST" action="testimonials.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
      <label>Client Name *<input type="text" name="client_name" class="adm-input" maxlength="150" required value="<?= e($form['client_name']) ?>"></label>
      <label>Designation<input type="text" name="designation" class="adm-input" maxlength="200" value="<?= e($form['designation']) ?>"></label>
      <label>Company<input type="text" name="company" class="adm-input" maxlength="150" value="<?= e($form['company']) ?>"></label>
      <label>Rating (1 - 5) *<input type="number" name="rating" class="adm-input" min="1" max="5" step="0.1" required value="<?= e((string) $form['rating']) ?>"></label>
      <label>Sort Order<input type="number" name="sort_order" class="adm-input" value="<?= (int) $form['sort_order'] ?>"></label>
      <label>Company Logo (max 2MB)<input type="file" name="logo" class="adm-input" accept=".jpg,.jpeg,.png,.webp"></label>
    </div>

    <label style="display: block; margin-bottom: 1rem;">Review *
      <textarea name="review" class="adm-input" rows="4" maxlength="600" required><?= e($form['review']) ?></textarea>
    </label>

    <?php if (!empty($form['logo_path'])): ?>
      <p><img src="<?= e(getAssetUrl($form['logo_path'])) ?>" alt="" style="height: 36px; vertical-align: middle; background: #fff; padding: 4px;">
        <label><input type="checkbox" name="remove_logo" value="1"> Remove logo</label></p>
    <?php endif; ?>

    <fieldset style="border: 1px solid rgba(255,255,255,0.15); border-radius: 8px; padding: 1rem; margin-bottom: 1rem;">
      <legend>Show on these pages</legend>
      <p style="margin: 0 0 0.75rem;">
        <button type="button" class="btn-adm btn-adm-secondary btn-adm-sm" onclick="this.closest('fieldset').querySelectorAll('input').forEach(function (box) { box.checked = true; })">Select all</button>
        <button type="button" class="btn-adm btn-adm-secondary btn-adm-sm" onclick="this.closest('fieldset').querySelectorAll('input').forEach(function (box) { box.checked = false; })">Clear</button>
      </p>
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.5rem 1rem;">
        <?php foreach ($pageOptions as $key => $label): ?>
          <label><input type="checkbox" name="pages[]" value="<?= e($key) ?>" <?= testimonialShowsOn($form, $key) ? 'checked' : '' ?>> <?= e($label) ?></label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <p><label><input type="checkbox" name="is_published" value="1" <?= $form['is_published'] ? 'checked' : '' ?>> Show on website</label></p>

    <button type="submit" class="btn-adm btn-adm-primary">Save Testimonial</button>
    <?php if ($form['id']): ?><a href="testimonials.php" class="btn-adm btn-adm-secondary">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="admin-card" style="padding: 1.5rem; overflow-x: auto;">
  <?php if (!$rows): ?>
    <p style="color: var(--adm-text-muted); margin: 0;">No testimonials yet. The home page section stays hidden until you publish one.</p>
  <?php else: ?>
    <table class="adm-table" style="width: 100%;">
      <thead><tr><th>Client</th><th>Review</th><th>Rating</th><th>Order</th><th>Shows On</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <tr>
            <td><strong><?= e($row['client_name']) ?></strong><br><small><?= e($row['company']) ?></small></td>
            <td><?= e(mb_strimwidth($row['review'], 0, 90, '...')) ?></td>
            <td><?= number_format((float) $row['rating'], 1) ?></td>
            <td><?= (int) $row['sort_order'] ?></td>
            <?php $shown = array_filter(array_keys($pageOptions), static fn(string $key): bool => testimonialShowsOn($row, $key)); ?>
            <td title="<?= e(implode(', ', array_map(static fn(string $key): string => $pageOptions[$key], $shown))) ?>">
              <?= count($shown) === count($pageOptions) ? 'All pages' : (count($shown) . ' page(s)') ?>
            </td>
            <td><?= $row['is_published'] ? 'Published' : 'Hidden' ?></td>
            <td style="white-space: nowrap;">
              <a href="testimonials.php?edit=<?= (int) $row['id'] ?>" class="btn-adm btn-adm-secondary btn-adm-sm">Edit</a>
              <form method="POST" action="testimonials.php" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                <button name="action" value="toggle" class="btn-adm btn-adm-secondary btn-adm-sm"><?= $row['is_published'] ? 'Hide' : 'Publish' ?></button>
                <button name="action" value="delete" class="btn-adm btn-adm-danger btn-adm-sm" onclick="return confirm('Delete this testimonial?');">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
