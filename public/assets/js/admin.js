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

    const navigation = document.querySelector(".admin-nav");
    if (navigation) {
        const sync = () => {
            const hash = location.hash === "#new-model" ? "#catalog" : location.hash || "#overview";
            navigation.querySelectorAll("a").forEach((link) => {
                if (link.getAttribute("href") === hash) link.setAttribute("aria-current", "location");
                else link.removeAttribute("aria-current");
            });
            if (location.hash === "#new-model") {
                const model = document.getElementById("new-model");
                model.open = true;
            }
        };
        window.addEventListener("hashchange", sync);
        document.querySelectorAll('a[href="#new-model"]').forEach((link) => {
            link.addEventListener("click", () => { document.getElementById("new-model").open = true; });
        });
        sync();
    }
})();
