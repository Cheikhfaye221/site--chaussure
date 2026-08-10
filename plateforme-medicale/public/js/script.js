/**
 * MediCare Sénégal — Scripts front-end (Étape 1)
 * Interactions simples : menu de navigation responsive et fermeture
 * automatique des messages d'alerte.
 */

document.addEventListener('DOMContentLoaded', function () {
    initMobileNav();
    initAutoHideAlerts();
});

/**
 * Gère l'ouverture / fermeture du menu de navigation sur mobile.
 */
function initMobileNav() {
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');

    if (!navToggle || !mainNav) {
        return;
    }

    navToggle.addEventListener('click', function () {
        const isOpen = mainNav.classList.toggle('is-open');
        navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    mainNav.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            mainNav.classList.remove('is-open');
            navToggle.setAttribute('aria-expanded', 'false');
        });
    });
}

/**
 * Masque automatiquement les messages flash après quelques secondes.
 */
function initAutoHideAlerts() {
    const alerts = document.querySelectorAll('.alert');

    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.4s ease';
            alert.style.opacity = '0';
            setTimeout(function () {
                alert.remove();
            }, 400);
        }, 6000);
    });
}
