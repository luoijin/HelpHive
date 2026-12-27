<?php
declare(strict_types=1);

$pageTitle = $title ?? 'HelpHive — Community Volunteering Platform';
$userMode = Auth::user() ? 'user' : 'guest';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <!-- Google Fonts: Montserrat & Outfit -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,600&family=Outfit:wght@500;600;700;800;900&display=swap" rel="stylesheet">
  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>?v=<?= filemtime(BASE_PATH . '/public/assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/account.css') ?>?v=<?= filemtime(BASE_PATH . '/public/assets/css/account.css') ?>">
</head>
<body data-mode="<?= e($userMode) ?>" data-bookmark-role="<?= e(Auth::user()['role'] ?? 'guest') ?>">

  <?php require __DIR__ . '/header.php'; ?>
  <?php $requestPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH); ?>
  <?php if (Auth::user() && (Auth::user()['role'] ?? '') !== Auth::ADMIN && (str_starts_with($requestPath, '/volunteer/') || str_starts_with($requestPath, '/org/') || str_starts_with($requestPath, '/account/') || in_array($requestPath, ['/profile', '/notifications'], true))): ?>
    <?php require __DIR__ . '/user_sidebar.php'; ?>
  <?php endif; ?>

  <!-- ================= MAIN CONTENT ================= -->
  <main class="main-wrapper">
    <?= $content ?? '' ?>
  </main>

  <?php require __DIR__ . '/footer.php'; ?>
  <?php require __DIR__ . '/modals.php'; ?>
  <div class="sr-only" id="bookmark-feedback" role="status" aria-live="polite"></div>

  <script src="<?= asset('assets/js/app.js') ?>?v=<?= filemtime(BASE_PATH . '/public/assets/js/app.js') ?>"></script>
  <script>
    if (window.lucide) {
      lucide.createIcons();
    }
  </script>
</body>
</html>
