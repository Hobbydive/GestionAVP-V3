
document.addEventListener("DOMContentLoaded", () => {

    const menuToggle = document.getElementById("menuToggle");
    const appNav = document.getElementById("appNav");

    if (!menuToggle || !appNav) return;

    // Ouverture / fermeture du menu mobile
    menuToggle.addEventListener("click", () => {

        const ouvert = appNav.classList.toggle("open");

        menuToggle.setAttribute("aria-expanded", ouvert);

    });

    // Gestion des sous-menus sur mobile
    document.querySelectorAll(".dropdown-toggle").forEach(button => {

        button.addEventListener("click", () => {

            const dropdown = button.closest(".nav-dropdown");

            dropdown.classList.toggle("open");

        });

    });

});
