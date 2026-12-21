<div class="materials-list">
    <?php foreach ([0 => ['label' => '', 'active' => true, 'hex' => '#99603a']] + materials() as $mid => $mat):
        $materialFailed = $error !== '' && $noticeTarget === 'materials' && input('id') === (string)($mid ?: '');
        $materialValue = static fn(string $key): string => $materialFailed ? input($key) : ($mat[$key] ?? '');
        $texture = $materialFailed ? input('texture') : ($mat['photo'] ?? '');
    ?>
        <details class="maintenance-setting material-card" <?= $materialFailed ? 'open' : '' ?>>
            <summary>
                <?php if ($mid): ?>
                    <span class="leather-dot" style="background-color:<?= e($mat['hex']) ?>" aria-hidden="true"></span>
                    <strong><?= e(implode(' · ', array_filter([$mat['label'], $mat['thickness']]))) ?></strong>
                    <span class="status-badge <?= $mat['active'] ? 'status-ready' : 'neutral' ?>"><?= $mat['active'] ? 'Dostępna' : 'Brak' ?></span>
                <?php else: ?>
                    <span class="add-icon" aria-hidden="true">+</span><strong>Dodaj skórę</strong>
                <?php endif; ?>
                <span class="chevron" aria-hidden="true">⌄</span>
            </summary>
            <form method="post" action="/admin/#materials" enctype="multipart/form-data" class="admin-form form-grid">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
                <input type="hidden" name="id" value="<?= $mid ?: '' ?>" />
                <?php foreach (['label'=>'Nazwa koloru', 'type'=>'Rodzaj skóry', 'article'=>'Artykuł', 'thickness'=>'Grubość (np. 1,4 mm)', 'hex'=>'Kolor', 'note'=>'Notatka prywatna'] as $key => $caption): ?>
                    <label><?= e($caption) ?><input type="<?= $key === 'hex' ? 'color' : 'text' ?>" name="<?= e($key) ?>" <?= $key === 'label' ? 'required' : '' ?> value="<?= e($materialValue($key)) ?>" /></label>
                <?php endforeach; ?>
                <label>Zdjęcie<select name="texture">
                    <option value="">Domyślne</option>
                    <?php foreach ($library as $url): ?>
                        <option value="<?= e($url) ?>" <?= $texture === $url ? 'selected' : '' ?>><?= e(basename($url)) ?></option>
                    <?php endforeach; ?>
                </select></label>
                <label>Lub wgraj zdjęcie<input type="file" name="texture_upload" accept="image/png,image/jpeg,image/webp" /></label>
                <label class="inline-check"><input type="checkbox" name="active" value="1" <?= ($materialFailed ? input('active') === '1' : $mat['active']) ? 'checked' : '' ?> />Dostępna</label>
                <button class="admin-button primary" name="action" value="material">Zapisz materiał</button>
            </form>
        </details>
    <?php endforeach; ?>
</div>
