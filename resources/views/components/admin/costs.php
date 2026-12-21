<div class="maintenance-setting admin-form form-grid" data-calculator>
    <?php foreach (['Skóra (zł)', 'Okucia (zł)', 'Pozostałe koszty (zł)', 'Czas (h)', 'Stawka (zł/h)', 'Narzut (%)'] as $caption): ?>
        <label><?= e($caption) ?><input type="number" min="0" step="0.01" value="0" /></label>
    <?php endforeach; ?>
    <output class="full-field" aria-live="polite"></output>
    <noscript>Włącz JavaScript, aby obliczyć koszt i proponowaną cenę.</noscript>
</div>
