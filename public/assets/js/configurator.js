(() => {
    const form = document.getElementById("config-form");
    if (!form) return;
    const summary = document.getElementById("live-summary");
    const swatch = document.getElementById("swatch-preview");
    const preview = form.querySelector(".summary-panel");
    const status = document.getElementById("preview-status");
    const selects = [...form.querySelectorAll("select")];
    const length = form.elements.custom_length;
    const personal = form.elements.personalization;

    function update() {
        const custom = length && form.elements.size.value === "custom";
        if (length) {
            document.getElementById("custom-length-field").hidden = !custom;
            length.disabled = !custom;
            length.required = custom;
        }
        let changed = personal.value !== personal.defaultValue ||
            (custom && length.value !== length.defaultValue);
        summary.replaceChildren();
        const title = document.createElement("strong");
        title.textContent = "Twoja konfiguracja";
        summary.append(title);
        for (const select of selects) {
            const option = select.selectedOptions[0];
            if (!option?.defaultSelected) changed = true;
            const row = document.createElement("div");
            const value = select.name === "size" && custom && length.value && length.validity.valid
                ? length.value + " cm" : option?.textContent || "—";
            row.textContent = select.labels[0].textContent + ": " + value;
            summary.append(row);
        }
        swatch.style.backgroundColor = form.elements.leather.selectedOptions[0]?.dataset.color || "#f5f6f3";
        if (preview) {
            preview.hidden = Boolean(changed);
            status.hidden = !changed;
        }
    }

    for (const field of [...selects, personal, length].filter(Boolean)) {
        field.addEventListener("input", update);
        field.addEventListener("change", update);
    }
    window.addEventListener("pageshow", update);
    update();
})();
