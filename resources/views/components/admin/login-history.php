<section id="login-history" class="admin-section">
    <div class="section-heading"><div><p class="admin-eyebrow">BEZPIECZEŃSTWO</p><h2>Historia logowania</h2><p class="admin-muted">Najnowsze 200 zdarzeń. Czas lokalny: Europe/Warsaw. Retencja do 90 dni, maksymalnie 5000 wpisów (czyszczenie przy logowaniu i otwarciu panelu).</p></div></div>
    <div class="filter-bar" data-filter-bar hidden><label>Szukaj<input type="search" data-search="logins" placeholder="Adres IP, urządzenie lub przeglądarka" /></label><label>Wynik<select data-select="logins"><option value="">Wszystkie zdarzenia</option><?php foreach(loginResultLabels() as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label></div>
    <div class="orders-list" data-list="logins">
        <?php foreach($loginHistory as $event): $date=(new DateTimeImmutable('@'.$event['created_at']))->setTimezone(new DateTimeZone('Europe/Warsaw')); ?>
        <details class="order-card login-event" data-filter-item data-category="<?= e($event['result']) ?>" data-search-text="<?= e($event['ip'].' '.$event['os'].' '.$event['browser'].' '.$event['device'].' '.$event['user_agent']) ?>">
            <summary class="order-summary"><span class="order-identity"><strong><?= e($event['ip']?:'Nieznany adres') ?></strong><small><?= e($event['browser'].' · '.$event['os'].' · '.$event['device']) ?></small></span><span class="order-date"><?= e($date->format('d.m.Y H:i:s T')) ?></span><span class="status-badge <?= $event['result']==='success'?'status-ready':($event['result']==='logout'?'neutral':'status-cancelled') ?>"><?= e(loginResultLabels()[$event['result']]??$event['result']) ?></span><span class="edit-label">Szczegóły <span class="chevron" aria-hidden="true">⌄</span></span></summary>
            <div class="order-body"><h3>User-Agent (informacja przekazana przez klienta)</h3><p class="login-user-agent"><?= e($event['user_agent']?:'Brak informacji') ?></p><p class="admin-muted">Adres pochodzi z REMOTE_ADDR serwera. Typ urządzenia, system i przeglądarka są przybliżone i mogą być nieprawdziwe.</p></div>
        </details>
        <?php endforeach; ?>
        <?php if(!$loginHistory): ?><div class="empty-state">Brak zdarzeń logowania.</div><?php endif; ?>
        <p class="empty-state" data-empty="logins" hidden>Nie znaleziono pasujących zdarzeń.</p>
    </div>
</section>
