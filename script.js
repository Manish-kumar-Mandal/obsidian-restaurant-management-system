
/* ===== Mobile Navigation ===== */

const menuToggle = document.getElementById("menu-toggle");
const navLinks = document.getElementById("nav-links");

if (menuToggle && navLinks) {
    menuToggle.addEventListener("click", function () {
        navLinks.classList.toggle("show");

        const isOpen = navLinks.classList.contains("show");
        menuToggle.setAttribute("aria-expanded", isOpen);
    });

    document.querySelectorAll(".nav-links a").forEach(function (link) {
        link.addEventListener("click", function () {
            navLinks.classList.remove("show");
            menuToggle.setAttribute("aria-expanded", "false");
        });
    });
}


/* ===== Food Category Filters ===== */

const filterButtons = document.querySelectorAll(".filter-btn");
const foodCards = document.querySelectorAll(".food-card");

filterButtons.forEach(function (button) {
    button.addEventListener("click", function () {

        filterButtons.forEach(function (btn) {
            btn.classList.remove("active");
        });

        button.classList.add("active");

        const category = button.dataset.category;

        foodCards.forEach(function (card) {
            if (
                category === "all" ||
                card.dataset.category === category
            ) {
                card.style.display = "";
            } else {
                card.style.display = "none";
            }
        });
    });
});

const cartSuccessMessage = document.querySelector(".cart-success-message");
if (cartSuccessMessage) {
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.delete("cart_added");
    window.history.replaceState({}, document.title, currentUrl.pathname + currentUrl.search + currentUrl.hash);

    const toast = document.createElement("div");
    toast.className = "cart-toast";
    toast.setAttribute("role", "status");
    toast.setAttribute("aria-live", "polite");

    const icon = document.createElement("span");
    icon.className = "cart-toast-icon";
    icon.setAttribute("aria-hidden", "true");
    icon.textContent = "✓";

    const text = document.createElement("span");
    text.className = "cart-toast-text";
    text.textContent = cartSuccessMessage.textContent.trim();

    const close = document.createElement("button");
    close.className = "cart-toast-close";
    close.type = "button";
    close.setAttribute("aria-label", "Close message");
    close.textContent = "×";

    const progress = document.createElement("span");
    progress.className = "cart-toast-progress";
    progress.setAttribute("aria-hidden", "true");

    toast.append(icon, text, close, progress);
    document.body.appendChild(toast);

    function dismissToast() {
        toast.classList.add("is-leaving");
        window.setTimeout(function () {
            toast.remove();
        }, 250);
    }

    close.addEventListener("click", dismissToast);
    window.requestAnimationFrame(function () {
        toast.classList.add("is-visible");
    });
    window.setTimeout(dismissToast, 4000);
}

