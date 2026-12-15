(() => {
    const form = document.getElementById("config-form");
    if (!form) return;
    const summary = document.getElementById("live-summary");
    const swatch = document.getElementById("swatch-preview");
    const colors = { cognac:"#a66b3e", brown:"#63402c", black:"#242424", natural:"#d5b28d", olive:"#656b49" };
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
        swatch.style.backgroundColor=colors[form.elements.leather.value] || "#f5f6f3";
    };
    form.addEventListener("change",update);
    update();
})();
