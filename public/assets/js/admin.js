(() => {
    const passwordToggle = document.querySelector("[data-password-toggle]");
    if (passwordToggle) {
        const input = document.getElementById("password");
        passwordToggle.hidden = false;
        passwordToggle.addEventListener("click", () => {
            const show = input.type === "password";
            input.type = show ? "text" : "password";
            passwordToggle.textContent = show ? "Ukryj" : "Pokaż";
            passwordToggle.setAttribute("aria-pressed", String(show));
        });
    }

    document.querySelectorAll("[data-filter-bar]").forEach((bar) => {
        const search = bar.querySelector("[data-search]");
        const select = bar.querySelector("[data-select]");
        const key = search.dataset.search;
        const list = document.querySelector('[data-list="' + key + '"]');
        const items = Array.from(list.querySelectorAll("[data-filter-item]"));
        if (!items.length) return;
        bar.hidden = false;
        const empty = list.querySelector("[data-empty]");
        const normalize = (value) => value.toLocaleLowerCase("pl").trim();
        const filter = () => {
            let count = 0;
            items.forEach((item) => {
                const matches = normalize(item.dataset.searchText).includes(normalize(search.value)) &&
                    (!select.value || item.dataset.category === select.value);
                item.hidden = !matches;
                if (matches) count++;
            });
            empty.hidden = count !== 0;
        };
        search.addEventListener("input", filter);
        select.addEventListener("change", filter);
        filter();
    });

    document.querySelectorAll(".model-form").forEach((form) => {
        const preview = form.querySelector("[data-photo-preview]");
        const select = form.querySelector("[data-photo-select]");
        const input = form.querySelector("[data-photo-input]");
        let url = null;
        const update = () => {
            if (url) URL.revokeObjectURL(url);
            url = input.files[0] ? URL.createObjectURL(input.files[0]) : null;
            preview.src = url || select.value;
        };
        select.addEventListener("change", update);
        input.addEventListener("change", update);
    });

    // Keep belt-only inputs visible without JS; hide them for other categories when JS is available.
    document.querySelectorAll(".model-form").forEach(form => {
        const fields=form.querySelector("[data-belt-fields]");
        const category=form.elements.category;
        const update=()=>{ fields.hidden=category.value!=="paski"; };
        category.addEventListener("change",update); update();
    });
    const dirty=new Set();
    document.querySelectorAll(".model-form, #site-settings form, .internal-note").forEach(form=>{
        form.addEventListener("change",()=>dirty.add(form));
        form.addEventListener("input",()=>dirty.add(form));
        form.addEventListener("submit",()=>dirty.delete(form));
    });
    window.addEventListener("beforeunload",event=>{
        if (dirty.size) { event.preventDefault(); event.returnValue=""; }
    });
    const navigation = document.querySelector(".admin-nav");
    if (navigation) {
        const sync = () => {
            const hash = location.hash === "#new-model" || location.hash.startsWith("#model-") ? "#catalog" : location.hash.startsWith("#order-") ? "#orders" : location.hash || "#overview";
            navigation.querySelectorAll("a").forEach((link) => {
                if (link.getAttribute("href") === hash) link.setAttribute("aria-current", "location");
                else link.removeAttribute("aria-current");
            });
            if (location.hash === "#new-model" || location.hash.startsWith("#model-") || location.hash.startsWith("#order-")) {
                const item = document.getElementById(location.hash.slice(1));
                if (item) item.open = true;
            }
        };
        window.addEventListener("hashchange", sync);
        document.querySelectorAll('a[href="#new-model"]').forEach((link) => {
            link.addEventListener("click", () => { document.getElementById("new-model").open = true; });
        });
        sync();
    }
})();

document.querySelectorAll('.model-form').forEach(form=>{
    const sync=()=>form.querySelectorAll('[data-spec]').forEach(row=>row.hidden=row.dataset.spec!==form.elements.category.value);
    form.elements.category.addEventListener('change',sync);
    sync();
});
const calc=document.querySelector('[data-calculator]');
if(calc){
    const money=new Intl.NumberFormat('pl-PL',{style:'currency',currency:'PLN'});
    const update=()=>{
        const fields=[...calc.querySelectorAll('input')];
        const out=calc.querySelector('output');
        if(fields.some(i=>!i.validity.valid)){out.value='Sprawdź kwoty.';return;}
        const [skin,metal,other,hours,rate,markup]=fields.map(i=>Number(i.value));
        const total=skin+metal+other+hours*rate;
        out.value='Koszt: '+money.format(total)+' · Proponowana cena: '+money.format(total*(1+markup/100));
    };
    calc.addEventListener('input',update);update();
}
