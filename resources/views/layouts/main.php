<?php
$isProduct=$page==='product' && isset($product);
$shareImage=$isProduct?$product['image']:coverUrl();
if (isset($entry)) { $shareImage=$entry['cover']; $description=$entry['excerpt']; }

if ($isProduct) $description=$product['description'];
$seo=$isProduct?$product:($entry??[]);
if (!empty($seo['seoTitle'])) $title=$seo['seoTitle'];
if (!empty($seo['seoDescription'])) $description=$seo['seoDescription'];
if (!empty($seo['seoImage'])) $shareImage=$seo['seoImage'];
if (!empty($seo['noindex'])) $noindex=true;
if (str_starts_with($shareImage,'/')) $shareImage=SITE_URL.$shareImage;
if ($page==='contact') $description='Skontaktuj się z pracownią Tutejszy w Iławie. Zapytaj o model, personalizację, termin realizacji lub wizytę w pracowni.';
if ($page==='about') $description='Poznaj Tutejszy, pracownię kaletniczą z Iławy. Zobacz, jak dobieramy skórę i ręcznie wykańczamy torby, portfele i paski.';
?>
<!DOCTYPE html>
<html lang="pl">
    <head>
        <meta charset="UTF-8" />
        <?php if (!empty($modelPreview) || !empty($preview)): ?><base target="_blank"><?php endif; ?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title><?= e($title) ?></title>
        <meta name="description" content="<?= e($description) ?>" />
        <?php if (!$noindex): ?><link rel="canonical" href="<?= e(SITE_URL . $path) ?>" /><?php else: ?><meta name="robots" content="noindex, nofollow" /><?php endif; ?>
        <meta name="theme-color" content="#202320" />
        <meta property="og:type" content="<?= isset($entry)?'article':'website' ?>" />
        <meta property="og:locale" content="pl_PL" />
        <meta property="og:site_name" content="Tutejszy" />
        <meta property="og:title" content="<?= e($title) ?>" />
        <meta property="og:description" content="<?= e($description) ?>" />
        <meta property="og:url" content="<?= e(SITE_URL . $path) ?>" />
        <meta property="og:image" content="<?= e($shareImage) ?>" />
        <meta name="twitter:card" content="summary_large_image" />
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <?php if ($path === "/"): ?><link rel="preload" as="image" href="<?= e(coverUrl()) ?>" /><?php endif; ?>
        <script type="application/ld+json">
        {"@context":"https://schema.org","@type":"Organization","name":"Tutejszy","url":"https://tutejszy.com/","email":<?= json_encode(workshopSettings()['email'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?>,"address":{"@type":"PostalAddress","addressLocality":"Iława","postalCode":"14-200","addressCountry":"PL"}}
        </script>
        <link
            href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&amp;display=swap"
            rel="stylesheet"
        />
        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha2/dist/css/bootstrap.min.css"
            rel="stylesheet"
            integrity="sha384-aFq/bzH65dt+w6FI2ooMVUpc+21e0SRygnTpmBvdBgSdnuTN7QbdgL+OapgHtvPp"
            crossorigin="anonymous"
        />
        <link href="/assets/css/variables.css?v=4" rel="stylesheet" />
        <link href="/assets/css/index.css?v=4" rel="stylesheet" type="text/css" />
        <link href="/assets/css/menu.css?v=6" rel="stylesheet" type="text/css" />
        <link href="/assets/css/footer.css?v=4" rel="stylesheet" />
        <link href="/assets/css/responsive.css?v=6" rel="stylesheet" />
        <script src="/assets/js/index.js?v=4" defer></script>
        <link rel="shortcut icon" type="image/x-icon" href="/favicon.ico" />
        <link href="/assets/css/catalog.css?v=9" rel="stylesheet" />
        <script src="/assets/js/configurator.js?v=5" defer></script>
    <?php if (!empty($GLOBALS['maintenancePreview'])): ?><link rel="stylesheet" href="/assets/css/maintenance.css?v=4" /><?php endif; ?>
    <script src="/assets/js/gallery.js?v=2" defer></script>
    <?php if ($isProduct && !$noindex): ?>
    <script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@type'=>'Product','name'=>$product['name'],'description'=>$description,'image'=>$shareImage,'url'=>SITE_URL.$path],JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR) ?></script>
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/css/journal.css?v=2">
    <?php if ($page==='contact' || $page==='about'): ?>
    <link rel="stylesheet" href="/assets/css/workshop.css?v=1">
    <?php endif; ?>
    <?php if (isset($entry) && !$noindex): ?>
    <script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@type'=>'Article','headline'=>$entry['title'],'description'=>$description,'datePublished'=>gmdate('c',$entry['date']),'image'=>$shareImage,'url'=>SITE_URL.$path,'author'=>['@type'=>'Organization','name'=>'Tutejszy']],JSON_HEX_TAG|JSON_THROW_ON_ERROR) ?></script>
    <?php endif; ?>
    </head>


<body class="<?= $path === '/' ? 'home-page' : 'inner-page' ?><?= !empty($GLOBALS['maintenancePreview']) ? ' maintenance-admin-view' : '' ?>">
<a class="skip-link" target="_self" href="#main-content">Przejdź do treści</a>
<?php if (!empty($GLOBALS['maintenancePreview'])): ?><aside class="maintenance-admin-bar">Tryb serwisowy · widok administratora <a href="/admin/#maintenance">Wróć do panelu</a></aside><?php endif; ?>
<?php require ROOT . '/resources/views/components/navigation.php'; ?>
<?php require $view; ?>
<?php require ROOT . '/resources/views/components/footer.php'; ?>
</body>
</html>
