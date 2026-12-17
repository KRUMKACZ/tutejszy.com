<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#202320" />
    <title>Przerwa techniczna | Tutejszy</title>
    <link rel="icon" href="/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="/assets/css/variables.css?v=3" />
    <link rel="stylesheet" href="/assets/css/maintenance.css?v=1" />
</head>
<body class="maintenance-page">
    <main class="maintenance-shell">
        <div class="maintenance-brand"><img src="/assets/images/tutejszy-logo-v2.svg" width="38" height="38" alt="" /><span>TUTEJSZY<small>.COM</small></span></div>
        <section class="maintenance-copy" aria-labelledby="maintenance-heading">
            <p class="maintenance-kicker"><span aria-hidden="true"></span> PRZERWA TECHNICZNA</p>
            <h1 id="maintenance-heading">Dopracowujemy<br />każdy szczegół.</h1>
            <p class="maintenance-lead">Strona jest chwilowo niedostępna z powodu prac technicznych. Dziękujemy za cierpliwość i zapraszamy ponownie.</p>
            <div class="maintenance-contact"><span>Masz pytanie?</span><a href="mailto:<?= e(workshopSettings()['email']) ?>"><?= e(workshopSettings()['email']) ?></a></div>
            <a class="maintenance-retry" href="/">Sprawdź ponownie <span aria-hidden="true">↗</span></a>
            <?php if ($preview): ?><p class="maintenance-preview-note">Podgląd administratora · <a href="/admin/#maintenance">Wróć do panelu</a></p><?php endif; ?>
        </section>
        <footer class="maintenance-footer"><span>Ręcznie wykonane. Z pasją. Na lata.</span><span>IŁAWA · POLSKA</span></footer>
    </main>
</body>
</html>
