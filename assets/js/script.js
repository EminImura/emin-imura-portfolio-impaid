(() => {
    const root = document.documentElement;
    const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    root.classList.add("js");

    /* ---------- Scroll reveal ---------- */
    if (!prefersReducedMotion) {
        const revealTargets = document.querySelectorAll("[data-reveal]");
        const revealObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("in-view");
                        revealObserver.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12 }
        );
        revealTargets.forEach((el) => revealObserver.observe(el));
    }

    /* ---------- Nav state ---------- */
    const nav = document.getElementById("topnav");
    const navLinks = document.querySelectorAll('.nav-links a[data-section]');
    const sections = [...navLinks]
        .map((link) => document.getElementById(link.dataset.section))
        .filter(Boolean);

    function onScroll() {
        if (nav) nav.classList.toggle("scrolled", window.scrollY > 40);

        const pos = window.scrollY + window.innerHeight * 0.4;
        let current = null;
        sections.forEach((sec) => {
            if (sec.offsetTop <= pos) current = sec.id;
        });
        navLinks.forEach((link) => {
            link.classList.toggle("active", link.dataset.section === current);
        });
    }

    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();

    /* ---------- Theme toggle ---------- */
    const THEME_KEY = "portfolio-theme";
    const toggle = document.getElementById("themeToggle");

    if (toggle) {
        toggle.addEventListener("click", () => {
            const next = root.getAttribute("data-theme") === "light" ? "dark" : "light";
            root.setAttribute("data-theme", next);
            try { localStorage.setItem(THEME_KEY, next); } catch (e) {}
        });
    }

    /* ---------- Login modal ---------- */
    const modal = document.getElementById("loginModal");
    const openLogin = document.getElementById("openLogin");
    const closeLogin = document.getElementById("closeLogin");
    const loginForm = document.getElementById("loginForm");
    const loginAlert = document.getElementById("loginAlert");

    function openModal() {
        if (modal) modal.hidden = false;
        const username = document.getElementById("loginUsername");
        if (username) username.focus();
    }

    function closeModal() {
        if (modal) modal.hidden = true;
        if (loginAlert) loginAlert.hidden = true;
        if (loginForm) loginForm.reset();
    }

    if (openLogin) {
        openLogin.addEventListener("click", (e) => {
            e.preventDefault();
            openModal();
        });
    }

    if (closeLogin) closeLogin.addEventListener("click", closeModal);

    if (modal) {
        modal.addEventListener("click", (e) => {
            if (e.target === modal) closeModal();
        });
    }

    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && modal && !modal.hidden) closeModal();
    });

    if (loginForm) {
        loginForm.addEventListener("submit", async (e) => {
            e.preventDefault();

            const formData = new URLSearchParams(new FormData(loginForm));

            try {
                const response = await fetch(loginForm.action, {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: formData,
                });

                const data = await response.json();

                if (data.success) {
                    window.location.href = data.redirect || "admin/index.php";
                } else {
                    loginAlert.textContent = data.message || "Login failed.";
                    loginAlert.hidden = false;
                }
            } catch (err) {
                loginAlert.textContent = "Could not reach the server. Please try again.";
                loginAlert.hidden = false;
            }
        });
    }

    /* ---------- Work browser ---------- */
    const workItems = document.querySelectorAll(".work-index-item");
    const workSlides = document.querySelectorAll(".work-slide");
    const workPanels = document.querySelectorAll(".work-panel");
    const workCounter = document.getElementById("workCounter");

    if (workItems.length > 0) {
        let active = 0;
        const total = workItems.length;

        function activate(index) {
            active = (index + total) % total;
            workItems.forEach((item, k) => {
                const on = k === active;
                item.classList.toggle("is-active", on);
                item.setAttribute("aria-selected", on ? "true" : "false");
            });
            workSlides.forEach((slide, k) => {
                slide.hidden = k !== active;
            });
            workPanels.forEach((panel, k) => {
                panel.hidden = k !== active;
            });
            if (workCounter) {
                workCounter.textContent = String(active + 1).padStart(2, "0") + " / " + String(total).padStart(2, "0");
            }
        }

        workItems.forEach((item, k) => {
            item.addEventListener("click", () => activate(k));
        });

        const prevButton = document.getElementById("prevProject");
        const nextButton = document.getElementById("nextProject");
        if (prevButton) prevButton.addEventListener("click", () => activate(active - 1));
        if (nextButton) nextButton.addEventListener("click", () => activate(active + 1));

        document.addEventListener("keydown", (e) => {
            if (modal && !modal.hidden) return;
            const tag = (document.activeElement && document.activeElement.tagName) || "";
            if (tag === "INPUT" || tag === "TEXTAREA") return;
            if (e.key === "ArrowLeft") activate(active - 1);
            if (e.key === "ArrowRight") activate(active + 1);
        });
    }
})();
