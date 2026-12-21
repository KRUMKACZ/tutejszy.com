<div class="filter-bar" data-filter-bar hidden><label>Wyszukaj zapytanie<input type="search" data-search="orders" placeholder="Numer, klient, telefon, e-mail lub model" /></label><label>Status<select data-select="orders"><option value="">Wszystkie statusy</option><?php foreach(statuses() as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label></div>
<div class="orders-list" data-list="orders">
    <?php foreach ($orders as $order): require ROOT.'/resources/views/components/admin/order-card.php'; endforeach; ?>
    <?php if (!$orders): ?><div class="empty-state"><span class="empty-icon" aria-hidden="true">≡</span><h3>Brak zapytań.</h3><p>Nowe zapytania klientów pojawią się w tym miejscu po ich przesłaniu.</p><a href="/katalog/" class="admin-button secondary">Otwórz katalog</a></div><?php endif; ?>
    <p class="empty-state" data-empty="orders" hidden>Nie znaleziono pasujących zapytań.</p>
</div>
