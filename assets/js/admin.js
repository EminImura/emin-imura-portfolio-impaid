/* Admin theme toggle — shares the same key as the public site.
   Initial theme is set by an inline script in each page head to avoid FOUC. */
(function () {
    var THEME_KEY = "portfolio-theme";
    var root = document.documentElement;
    var toggle = document.getElementById("themeToggle");

    if (toggle) {
        toggle.addEventListener("click", function () {
            var next = root.getAttribute("data-theme") === "light" ? "dark" : "light";
            root.setAttribute("data-theme", next);
            try { localStorage.setItem(THEME_KEY, next); } catch (e) {}
        });
    }
})();