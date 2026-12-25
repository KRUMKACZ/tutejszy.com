<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow" />
    <meta name="theme-color" content="#202320" />
    <title><?= e($title) ?></title>
    <link rel="icon" href="/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="/assets/css/variables.css?v=3" />
    <link rel="stylesheet" href="/assets/css/admin.css?v=10" />
    <script src="/assets/js/admin.js?v=6" defer></script>
    <?php if ($authenticated): ?>
    <link rel="stylesheet" href="/assets/css/studio-tools.css?v=2">
    <script src="/assets/js/studio-tools.js?v=2" defer></script>
    <link rel="stylesheet" href="/assets/css/journal-admin.css?v=4"><script src="/assets/js/journal-admin.js?v=4" defer></script>
    <link rel="stylesheet" href="/assets/css/studio-forms.css?v=1">
    <script src="/assets/js/studio-calendar.js?v=1" defer></script>
    <?php endif; ?>
</head>
<body class="admin-body <?= $authenticated ? 'admin-authenticated' : 'admin-guest' ?>">
    <a class="admin-skip" href="#main-content">Przejdź do treści</a>
    <?php require $view; ?>
</body>
</html>
