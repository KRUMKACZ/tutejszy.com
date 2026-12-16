(() => {
    const form = document.getElementById("config-form");
    if (!form) return;
    const summary = document.getElementById("live-summary");
    const swatch = document.getElementById("swatch-preview");
    const update = () => {
        summary.replaceChildren();
        const title=document.createElement("strong");
        title.textContent="Twoja konfiguracja";
        summary.append(title);
        for (const select of form.querySelectorAll("select")) {
            const row=document.createElement("div");
            row.textContent=select.labels[0].textContent+": "+select.selectedOptions[0].textContent;
            summary.append(row);
        }
        swatch.style.backgroundColor=form.elements.leather.selectedOptions[0]?.dataset.color || "#f5f6f3";
    };
    form.addEventListener("change",update);
    update();
})();
