<div class="maintenance-setting <?= $maintenance?'maintenance-active':'' ?>">
    <div class="maintenance-setting-top"><span class="status-dot <?= $maintenance?'off':'on' ?>" aria-hidden="true"></span><strong><?= $maintenance?'Strona w trybie serwisowym':'Strona dostępna publicznie' ?></strong><span class="status-badge <?= $maintenance?'status-review':'status-ready' ?>"><?= $maintenance?'Włączony':'Wyłączony' ?></span></div>
    <p><?= $maintenance?'Odwiedzający widzą komunikat o pracach technicznych. Jako zalogowany administrator nadal masz dostęp do całej strony.':'Odwiedzający mają dostęp do strony. Włącz tryb serwisowy na czas zmian i aktualizacji.' ?></p>
    <div class="maintenance-actions">
        <?php if($maintenance): ?>
        <form method="post" action="/admin/#maintenance"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><input type="hidden" name="mode" value="0" /><button class="admin-button primary" name="action" value="maintenance">Wyłącz tryb serwisowy</button></form>
        <?php else: ?>
        <details class="maintenance-confirm"><summary class="admin-button secondary">Włącz tryb serwisowy</summary><p>Strona stanie się niedostępna dla odwiedzających. Panel pozostanie dostępny.</p><form method="post" action="/admin/#maintenance"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><input type="hidden" name="mode" value="1" /><button class="admin-button primary" name="action" value="maintenance">Potwierdź włączenie</button></form></details>
        <?php endif; ?>
        <a class="admin-button secondary" href="/admin/?preview=maintenance" target="_blank" rel="noopener">Podgląd komunikatu ↗</a>
        <a class="admin-button secondary" href="/" target="_blank" rel="noopener">Otwórz stronę ↗</a>
    </div>
</div>
