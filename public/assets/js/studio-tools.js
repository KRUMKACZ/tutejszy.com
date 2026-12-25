(() => {
    const byId = id => document.getElementById(id);
    byId('quick-entry').onclick = () => byId('j-new').click();

    const modelForm = byId('catalog-actions');
    const all = byId('model-all');
    const models = [...document.querySelectorAll('[form="catalog-actions"]')];
    function refreshModels() {
        let visible = 0, selected = 0;
        for (const input of models) {
            if (input.closest('details').hidden) input.checked = false;
            else visible++;
            if (input.checked) selected++;
        }
        all.checked = visible > 0 && selected === visible;
        all.indeterminate = selected > 0 && selected < visible;
        const apply = modelForm.querySelector('button');
        apply.disabled = !selected;
        apply.textContent = selected ? 'Zastosuj (' + selected + ')' : 'Zastosuj';
    }
    models.forEach(input => input.onchange = refreshModels);
    all.onchange = () => {
        models.forEach(input => input.checked = all.checked);
        refreshModels();
    };
    document.querySelectorAll('[data-search="catalog"],[data-select="catalog"]').forEach(el => {
        for (const type of ['input','change']) el.addEventListener(type, () => queueMicrotask(refreshModels));
    });
    modelForm.onsubmit = event => {
        refreshModels();
        const operation = modelForm.querySelector('select').selectedOptions[0].textContent;
        if (!models.some(m => m.checked) || !confirm(operation + ' — zastosować do zaznaczonych modeli?')) event.preventDefault();
    };
    refreshModels();

    const search = byId('photo-search'), filter = byId('photo-filter');
    if (search) {
        const cards = [...document.querySelectorAll('[data-photo]')];
        function update() {
            const term = search.value.toLowerCase().trim();
            let count = 0;
            for (const card of cards) {
                card.hidden = !card.textContent.toLowerCase().includes(term) || !card.dataset.photo.includes(filter.value);
                if (!card.hidden) count++;
            }
            byId('photo-count').textContent = count + ' / ' + cards.length;
        }
        search.oninput = filter.onchange = update;
        update();
    }
    for (const panel of document.querySelectorAll('details.studio-seo')) {
        const form = panel.closest('form');
        if (!form) continue;
        const field = name => form.elements.namedItem(name)?.value.trim();
        function show() {
            const title = field('seoTitle') || field('title') || field('model_name') || 'Tutejszy';
            const description = field('seoDescription') || field('excerpt') || field('description') || '';
            panel.querySelector('output').textContent = title + '\n' + description.slice(0,170);
        }
        for (const type of ['input','studio-seo']) form.addEventListener(type,show);
        show();
    }

    const preview = byId('device-view'), frame = preview.querySelector('iframe');
    const sizes = preview.querySelectorAll('[data-size]');
    for (const btn of sizes) btn.onclick = () => {
        frame.style.width = btn.dataset.size === 'fit' ? '100%' : btn.dataset.size + 'px';
        sizes.forEach(b => b.setAttribute('aria-pressed',String(b === btn)));
    };
    for (const link of document.querySelectorAll('[data-device-preview]')) {
        link.addEventListener('click', event => {
            if (!preview.showModal || event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            preview.querySelector('[data-preview-open]').href = link.href;
            frame.src = link.href;
            preview.showModal();
            preview.querySelector('[data-size="fit"]').click();
            frame.parentElement.scrollLeft = 0;
        });
    }
    preview.onclose = () => frame.removeAttribute('src');
})();
