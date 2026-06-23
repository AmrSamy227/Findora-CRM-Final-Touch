(function() {

    const theme = localStorage.getItem("theme") || "dark";
    if (theme === "light") document.documentElement.classList.add("light-theme");

    const lang = localStorage.getItem("lang") || "en";
    document.documentElement.setAttribute("lang", lang);
    document.documentElement.setAttribute("dir", lang === "ar" ? "rtl" : "ltr");
})();
