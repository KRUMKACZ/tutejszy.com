(() => {
    const navigation = document.querySelector(".navigation-fixed-top");
    const menu = document.querySelector("#main-navigation");
    const toggle = document.querySelector(".menu-toggle");
    if (!navigation || !menu || !toggle) return;
    const sync = () => {
        const scrolled = window.scrollY > 0;
        navigation.classList.toggle("navigation-transparent", scrolled);
        menu.classList.toggle("navbarScroll", scrolled);
    };
    const setOpen = (open) => {
        menu.classList.toggle("is-open", open);
        toggle.setAttribute("aria-expanded", String(open));
    };
    toggle.addEventListener("click", () => setOpen(!menu.classList.contains("is-open")));
    menu.addEventListener("click", (event) => {
        if (event.target.closest("a")) setOpen(false);
    });
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && menu.classList.contains("is-open")) {
            setOpen(false);
            toggle.focus();
        }
    });
    const media = window.matchMedia("(min-width: 992px)");
    const closeMenu = () => setOpen(false);
    if (typeof media.addEventListener === "function") media.addEventListener("change", closeMenu);
    else if (typeof media.addListener === "function") media.addListener(closeMenu);
    const closeOutside = event => {
        if (menu.classList.contains("is-open") && !navigation.contains(event.target)) setOpen(false);
    };
    document.addEventListener("focusin", closeOutside);
    document.addEventListener("pointerdown", closeOutside);
    window.addEventListener("scroll", sync, { passive: true });
    window.addEventListener("pageshow", () => { closeMenu(); sync(); });
    sync();
    navigation.classList.add("menu-ready");
})();

(() => {
    const video = document.querySelector("video[data-src]");
    if (!video) return;
    const load = () => {
        if (!video.dataset.src) return;
        video.src = video.dataset.src;
        delete video.dataset.src;
        if (!window.matchMedia("(prefers-reduced-motion: reduce)").matches &&
            !(navigator.connection && navigator.connection.saveData)) {
            video.play().catch(() => {});
        }
    };
    video.addEventListener("pointerdown", load, { once: true });
    if ("IntersectionObserver" in window) {
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                load();
                observer.disconnect();
            }
        }, { rootMargin: "150px" });
        observer.observe(video);
    } else load();
})();
