
const dateElement = document.getElementById("date");

if (dateElement) {
    dateElement.textContent = new Date().toLocaleDateString("fr-FR", {
        weekday: "long",
        year: "numeric",
        month: "long",
        day: "numeric"
    });
}
function showAlerts() {
    const dansPages = window.location.pathname.includes("/pages/");

    if (dansPages) {
        window.location.href = "alertes.html";
    } else {
        window.location.href = "pages/alertes.html";
    }
}
const navLinks = document.querySelectorAll(".menu-link, .nav-link");

navLinks.forEach(link => {
    link.addEventListener("click", function () {
        navLinks.forEach(item => {
            item.classList.remove("active");
        });

        this.classList.add("active");
    });
});
if (typeof lucide !== "undefined") {
    lucide.createIcons();
}

console.log("Smart-AGS est prêt !");
