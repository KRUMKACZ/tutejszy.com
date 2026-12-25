<form class="filter-bar order-search" method="post" action="/admin/#orders" role="search" aria-label="Zapytania">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <input type="hidden" name="action" value="order-search">
    <label>Wyszukaj zapytanie<input type="search" name="query" maxlength="120" value="<?= e($listing['query']) ?>" placeholder="Numer, klient, telefon, e-mail lub model"></label>
    <label>Status<select name="stage"><option value="">Wszystkie statusy</option>
        <?php foreach(statuses() as $key=>$label): ?>
        <option value="<?= e($key) ?>" <?= $listing['status']===$key?'selected':'' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select></label>
    <button class="admin-button primary">Szukaj</button>
    <a class="admin-button secondary" href="/admin/#orders">Wyczyść</a>
</form>
<div class="orders-list" data-list="orders">
    <?php if ($focusedOrder): ?>
        <p>Ostatnio edytowane zapytanie jest poza bieżącą listą.</p>
        <?php $order=$focusedOrder; require ROOT.'/resources/views/components/admin/order-card.php'; ?>
    <?php endif; ?>
    <?php foreach ($orders as $order): require ROOT.'/resources/views/components/admin/order-card.php'; endforeach; ?>
    <?php if (!$total): ?><div class="empty-state"><h3>Brak zapytań.</h3><p>Nowe zapytania klientów pojawią się w tym miejscu po ich przesłaniu.</p><a href="/katalog/" class="admin-button secondary">Otwórz katalog</a></div>
    <?php elseif (!$orders): ?><p class="empty-state">Nie znaleziono pasujących zapytań. <a href="/admin/#orders">Pokaż wszystkie</a></p><?php endif; ?>
</div>
<?php if ($listing['pages']>1):
    $current=$listing['page'];
    $pageUrl=static fn(int $n):string=>orderListUrl($listing['status'],$filterKey,$n).'#orders';
?>
<nav class="order-pages" aria-label="Strony zapytań">
    <?php if($current>1): ?><a href="<?= e($pageUrl($current-1)) ?>" rel="prev">← Poprzednia</a><?php endif; ?>
    <span>Strona <?= $current ?> z <?= $listing['pages'] ?></span>
    <?php if($current<$listing['pages']): ?><a href="<?= e($pageUrl($current+1)) ?>" rel="next">Następna →</a><?php endif; ?>
</nav>
<?php endif; ?>
