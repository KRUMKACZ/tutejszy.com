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
    <link rel="stylesheet" href="/assets/css/admin.css?v=5" />
    <script src="/assets/js/admin.js?v=3" defer></script>
</head>
<body class="admin-body <?= $authenticated ? 'admin-authenticated' : 'admin-guest' ?>">
    <a class="admin-skip" href="#main-content">Przejdź do treści</a>
    <?php require $view; ?>
</body>
</html>
