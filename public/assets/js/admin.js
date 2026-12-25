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
        const historyToggle = bar.parentElement.querySelector(".history-toggle");
        const previewSize = 5;
        let expanded = false;
        const normalize = (value) => value.toLocaleLowerCase("pl").trim();
        const filter = () => {
            const query = normalize(search.value);
            let count = 0;
            items.forEach((item) => {
                const matches = normalize(item.dataset.searchText).includes(query) &&
                    (!select.value || item.dataset.category === select.value);
                if (matches) count++;
                item.hidden = !matches || (historyToggle !== null && !expanded && count > previewSize);
            });
            empty.hidden = count !== 0;
            if (historyToggle) {
                historyToggle.hidden = count <= previewSize;
                if (historyToggle.hidden) return;
                historyToggle.setAttribute("aria-expanded", String(expanded));
                historyToggle.textContent = expanded ? "Pokaż mniej" : "Pokaż pozostałe (" + (count - previewSize) + ")";
            }
        };
        historyToggle?.addEventListener("click", () => {
            expanded = !expanded;
            filter();
            if (!expanded) historyToggle.scrollIntoView({ block: "nearest" });
        });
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

        // Submit only the selected category, keeping edits when switching back.
        const category = form.elements.category;
        const groups = form.querySelectorAll("[data-belt-fields], [data-spec]");
        const syncFields = () => {
            groups.forEach((group) => {
                group.hidden = (group.dataset.spec ?? "paski") !== category.value;
                group.querySelectorAll("input").forEach((field) => { field.disabled = group.hidden; });
            });
        };
        category.addEventListener("change", syncFields);
        syncFields();
    });

    const dirty = new Set();
    const modelForms = [...document.querySelectorAll(".model-form")];
    function reveal(node) {
        for(let parent=node.parentElement;parent;parent=parent.parentElement) {
            if(parent.tagName==="DETAILS") parent.open=true;
        }
    }
    const errorFields = [
        [/długości|długość paska/i,"belt_lengths"], [/grubość/i,"belt_thickness"],
        [/czas realizacji/i,"model_lead_time"], [/dopłaty/i,"extras[personal]"],
        [/cen|wycen/i,"price"], [/identyfikator/i,"slug"], [/kolor/i,"leather_custom"],
        [/kolejność na stronie/i,"rank"], [/zdjęcie|zdjęcia/i,"image"]
    ];
    for(const form of modelForms) {
        const status=form.querySelector("[data-model-status]");
        const error=form.querySelector("[data-model-error]");
        form.addEventListener("input",()=>status.textContent="Niezapisane zmiany");
        form.addEventListener("invalid",e=>reveal(e.target),true);
        if(error) {
            dirty.add(form);
            const name=errorFields.find(([rx])=>rx.test(error.firstChild.textContent))?.[1];
            let field=form.elements.namedItem(name||"");
            if(name==="extras[personal]") field=[...form.elements].find(n=>n.name.startsWith("extras[") && n.value && !/^\d{1,5}([.,]\d{1,2})?$/.test(n.value))||field;
            if(field&&!field.disabled) {
                reveal(field);
                field.setAttribute("aria-invalid","true");
                error.id="model-error";
                field.setAttribute("aria-describedby",error.id);
            }
            const target=field&&!field.disabled?field:error;
            window.addEventListener("load",()=>requestAnimationFrame(()=>{
                target.scrollIntoView({block:"center"});
                target.focus({preventScroll:true});
            }));
        }
        form.addEventListener("submit",()=>{
            try{
                const card=form.closest("details");
                sessionStorage.setItem("model-position",JSON.stringify({
                    slug:form.elements.slug.value,
                    offset:card.getBoundingClientRect().top,
                    panels:[...form.querySelectorAll("details")].map(d=>d.open)
                }));
            }catch{}
        });
    }
    try{
        const position=JSON.parse(sessionStorage.getItem("model-position"));
        sessionStorage.removeItem("model-position");
        if(position && document.querySelector("#catalog .notice-success")){
            const card=document.getElementById("model-"+position.slug);
            if(card){
                card.open=true;
                card.querySelectorAll(".model-form details").forEach((panel,i)=>panel.open=!!position.panels[i]);
                const status=card.querySelector("[data-model-status]");
                if(status)status.textContent="Zapisano zmiany";
                window.addEventListener("load",()=>requestAnimationFrame(()=>window.scrollBy(0,card.getBoundingClientRect().top-position.offset)));
            }
        }
    }catch{}
    document.addEventListener("keydown",event=>{
        if(!(event.ctrlKey||event.metaKey)||event.key.toLowerCase()!=="s"||document.querySelector("dialog[open]"))return;
        const open=modelForms.filter(f=>f.closest("details").open && f.getClientRects().length);
        const form=event.target.closest(".model-form") || (open.length===1 && dirty.has(open[0])?open[0]:null);
        if(!form)return;
        event.preventDefault();
        const submit=form.querySelector('[value="save-model"]');
        if(!event.repeat && !submit.disabled)form.requestSubmit(submit);
    });
    document.addEventListener("submit",event=>{
        const form=event.target;
        if(event.defaultPrevented||!form.matches(".model-form,.delete-inquiry,.inquiry-control,.internal-note,[enctype='multipart/form-data']"))return;
        if(form.hasAttribute("aria-busy")){event.preventDefault();return;}
        form.setAttribute("aria-busy","true");
        const status=form.querySelector("[data-model-status]");
        if(status)status.textContent="Zapisywanie…";
        // Keep the submitter enabled so its action is included in the POST.
    });
    window.addEventListener("pageshow",()=>{
        document.querySelectorAll('form[aria-busy]').forEach(form=>{
            if(form.id==="j-form")return;
            form.removeAttribute("aria-busy");
            const status=form.querySelector("[data-model-status]");
            if(status)status.textContent="";
        });
    });
    document.querySelectorAll(".model-form, .inquiry-control, .internal-note, [data-order-review], [data-order-notify], .inquiry-phone form, #site-settings form, #homepage form, #materials form, #requests-settings form").forEach((form) => {
        form.addEventListener("change", () => dirty.add(form));
        form.addEventListener("input", () => dirty.add(form));
        form.addEventListener("submit", () => dirty.delete(form));
    });
    document.querySelectorAll("[data-order-notify]").forEach((form) => {
        const card = form.closest(".inquiry");
        const status = card.querySelector("[data-saved-status]");
        const review = card.querySelector("[data-order-review]");
        const send = form.querySelector('button[value="order-notify"]');
        const reminder = form.querySelector("[data-save-reminder]");
        const message = form.elements.customer_message;
        const preview = form.querySelector("[data-preview-message]");
        const updateMessage = () => {
            const text = message.value.trim();
            preview.textContent = text ? "\n\n" + text : "";
        };
        message.addEventListener("input", updateMessage);
        updateMessage();
        const checkDraft = () => {
            const edited = review && (review.hasAttribute("data-unsaved") ||
                Array.from(review.querySelectorAll('input[name="parameters[]"], textarea'))
                    .some((field) => field.value !== field.defaultValue));
            const unsaved = status.value !== status.dataset.savedStatus || Boolean(edited);
            send.disabled = unsaved;
            reminder.hidden = !unsaved;
            if (review && !edited) dirty.delete(review);
        };
        status.addEventListener("change", checkDraft);
        review?.addEventListener("input", checkDraft);
        review?.addEventListener("change", checkDraft);
        checkDraft();
    });
    window.addEventListener("beforeunload", (event) => {
        if (dirty.size) {
            // If navigation is cancelled, the in-progress form must be editable again.
            document.querySelectorAll('form[aria-busy]:not(#j-form)').forEach(form=>{
                form.removeAttribute('aria-busy');
                dirty.add(form);
                const status=form.querySelector('[data-model-status]');
                if(status)status.textContent='Niezapisane zmiany';
            });
            event.preventDefault();
            event.returnValue = "";
        }
    });

    const sidebar = document.querySelector(".admin-sidebar");
    if (sidebar) {
        const toggle = sidebar.querySelector(".menu-toggle");
        const menu = document.getElementById("admin-menu");
        const narrow = window.matchMedia("(max-width: 800px)");
        const links = Array.from(menu.querySelectorAll(".admin-nav a"));
        const sections = links.map((link) => document.getElementById(link.hash.slice(1)));
        let current = menu.querySelector("[aria-current]");

        const revealLink = () => {
            const rect = current.getBoundingClientRect();
            const bounds = menu.getBoundingClientRect();
            if (rect.top < bounds.top) menu.scrollTop += rect.top - bounds.top;
            if (rect.bottom > bounds.bottom) menu.scrollTop += rect.bottom - bounds.bottom;
        };
        const setMenu = (open) => {
            toggle.hidden = !narrow.matches;
            toggle.setAttribute("aria-expanded", String(open));
            menu.hidden = narrow.matches && !open;
            if (!menu.hidden) revealLink();
        };
        sidebar.classList.add("has-toggle");
        setMenu(false);
        narrow.addEventListener("change", () => setMenu(false));
        toggle.addEventListener("click", () => setMenu(menu.hidden));
        menu.addEventListener("click", (event) => {
            if (narrow.matches && event.target.closest("a")) setMenu(false);
        });
        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && narrow.matches && !menu.hidden) {
                setMenu(false);
                toggle.focus();
            }
        });
        const closeOutside = (event) => {
            if (narrow.matches && !menu.hidden && !sidebar.contains(event.target)) setMenu(false);
        };
        document.addEventListener("click", closeOutside);
        document.addEventListener("focusin", closeOutside);

        const syncSection = () => {
            const atEnd = window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2;
            const threshold = narrow.matches ? sidebar.getBoundingClientRect().bottom + 32 : 48;
            let index = 0;
            for (let i = 1; i < sections.length; i++) {
                if (!atEnd && sections[i].getBoundingClientRect().top > threshold) break;
                index = i;
            }
            if (current === links[index]) return;
            current.removeAttribute("aria-current");
            current = links[index];
            current.setAttribute("aria-current", "location");
            if (!menu.hidden) revealLink();
        };
        const openTarget = () => {
            const target = document.getElementById(location.hash.slice(1));
            if (target?.matches(".model-card, .new-model-card, .order-card")) target.open = true;
            syncSection();
        };
        document.querySelectorAll('a[href="#new-model"]').forEach((link) => {
            link.addEventListener("click", () => { document.getElementById("new-model").open = true; });
        });
        window.addEventListener("hashchange", openTarget);
        window.addEventListener("scroll", syncSection, { passive: true });
        window.addEventListener("resize", syncSection);
        window.addEventListener("pageshow", syncSection);
        openTarget();
        // A bookmark from before pagination can point to an older inquiry.
        const oldLink = /^#order-([a-f0-9]{16})$/.exec(location.hash);
        const searchForm = document.querySelector(".order-search");
        if (oldLink && searchForm && !document.getElementById(location.hash.slice(1)) &&
            !document.querySelector(".notice-error")) {
            searchForm.elements.query.value = oldLink[1];
            searchForm.elements.stage.value = "";
            searchForm.requestSubmit();
        }
    }

    const calc = document.querySelector("[data-calculator]");
    if (calc) {
        const money = new Intl.NumberFormat("pl-PL", { style: "currency", currency: "PLN" });
        const fields = Array.from(calc.querySelectorAll("input"));
        const out = calc.querySelector("output");
        const update = () => {
            if (fields.some((field) => !field.validity.valid)) {
                out.value = "Sprawdź kwoty.";
                return;
            }
            const [skin, metal, other, hours, rate, markup] = fields.map((field) => Number(field.value));
            const total = skin + metal + other + hours * rate;
            out.value = "Koszt: " + money.format(total) + " · Proponowana cena: " + money.format(total * (1 + markup / 100));
        };
        calc.addEventListener("input", update);
        update();
    }
})();
