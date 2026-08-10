/**
 * MediCare Sénégal — Scripts front-end (Étape 2)
 * Interactions simples : menu de navigation responsive, fermeture
 * automatique des messages d'alerte, sélection du type de compte et
 * validation des formulaires de connexion/inscription côté client.
 *
 * IMPORTANT : cette validation est uniquement là pour améliorer
 * l'expérience utilisateur. La sécurité et la validité des données
 * sont toujours vérifiées côté serveur (PHP), qui reste la seule
 * source de vérité.
 */

document.addEventListener('DOMContentLoaded', function () {
    initMobileNav();
    initAutoHideAlerts();
    initRoleOptions();
    initRegisterFormValidation();
    initLoginFormValidation();
    initComingSoonButtons();
    initPhotoPreview();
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

/**
 * Affiche un court message temporaire (toast) en bas de l'écran, par
 * exemple pour indiquer qu'une fonctionnalité arrive bientôt.
 */
function showToast(message) {
    let container = document.getElementById('toastContainer');

    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = 'alert alert-info';
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(function () {
        toast.style.transition = 'opacity 0.4s ease';
        toast.style.opacity = '0';
        setTimeout(function () {
            toast.remove();
        }, 400);
    }, 4000);
}

/**
 * Affiche un message "Bientôt disponible" pour les fonctionnalités qui
 * ne sont pas encore développées (rendez-vous, recherche de médecin...).
 */
function initComingSoonButtons() {
    document.querySelectorAll('[data-coming-soon]').forEach(function (button) {
        button.addEventListener('click', function () {
            showToast(button.getAttribute('data-coming-soon') || 'Cette fonctionnalité sera bientôt disponible.');
        });
    });
}

/**
 * Affiche un aperçu immédiat de la photo de profil sélectionnée, avant
 * envoi du formulaire. La validation réelle (type, taille) reste
 * effectuée côté serveur : cet aperçu est un confort visuel uniquement.
 */
function initPhotoPreview() {
    document.querySelectorAll('input[type="file"][data-preview-target]').forEach(function (input) {
        input.addEventListener('change', function () {
            const target = document.getElementById(input.getAttribute('data-preview-target'));

            if (!target || !input.files || !input.files[0]) {
                return;
            }

            const file = input.files[0];
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

            if (!allowedTypes.includes(file.type)) {
                showToast('Formats acceptés pour la photo : JPG, PNG ou WEBP uniquement.');
                input.value = '';
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                showToast('La photo ne doit pas dépasser 2 Mo.');
                input.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (loadEvent) {
                target.src = loadEvent.target.result;
            };
            reader.readAsDataURL(file);
        });
    });
}

/**
 * Rend cliquables les cartes de sélection du type de compte (patient /
 * médecin) sur le formulaire d'inscription, en gardant les boutons
 * radio natifs pour l'accessibilité.
 */
function initRoleOptions() {
    const roleOptions = document.querySelectorAll('.role-option');

    if (roleOptions.length === 0) {
        return;
    }

    roleOptions.forEach(function (option) {
        const input = option.querySelector('input[type="radio"]');

        if (!input) {
            return;
        }

        input.addEventListener('change', function () {
            roleOptions.forEach(function (other) {
                other.classList.toggle('is-selected', other === option);
            });
        });
    });
}

/**
 * Affiche un message d'erreur sous un champ de formulaire.
 */
function setFieldError(form, fieldName, message) {
    const input = form.querySelector('[name="' + fieldName + '"]');
    const errorEl = form.querySelector('[data-error-for="' + fieldName + '"]');

    if (input) {
        input.classList.toggle('input-error', Boolean(message));
    }

    if (errorEl) {
        errorEl.textContent = message || '';
    }
}

function clearFieldErrors(form) {
    form.querySelectorAll('.field-error').forEach(function (el) {
        el.textContent = '';
    });
    form.querySelectorAll('.input-error').forEach(function (el) {
        el.classList.remove('input-error');
    });
}

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const SENEGAL_PHONE_PATTERN = /^(?:\+221|00221)?(?:33|7[0-8])\d{7}$/;

function isPasswordStrongEnough(password) {
    return password.length >= 8 && /[A-Za-z]/.test(password) && /[0-9]/.test(password);
}

/**
 * Validation côté client du formulaire d'inscription (en complément de
 * la validation côté serveur, qui reste obligatoire).
 */
function initRegisterFormValidation() {
    const form = document.getElementById('registerForm');

    if (!form) {
        return;
    }

    form.addEventListener('submit', function (event) {
        clearFieldErrors(form);

        let isValid = true;
        const data = new FormData(form);

        const firstName = (data.get('first_name') || '').toString().trim();
        const lastName = (data.get('last_name') || '').toString().trim();
        const email = (data.get('email') || '').toString().trim();
        const phone = (data.get('phone') || '').toString().replace(/[\s.-]/g, '');
        const password = (data.get('password') || '').toString();
        const passwordConfirm = (data.get('password_confirm') || '').toString();

        if (firstName.length < 2) {
            setFieldError(form, 'first_name', 'Veuillez saisir un prénom valide.');
            isValid = false;
        }

        if (lastName.length < 2) {
            setFieldError(form, 'last_name', 'Veuillez saisir un nom valide.');
            isValid = false;
        }

        if (!EMAIL_PATTERN.test(email)) {
            setFieldError(form, 'email', 'Veuillez saisir une adresse e-mail valide.');
            isValid = false;
        }

        if (!SENEGAL_PHONE_PATTERN.test(phone)) {
            setFieldError(form, 'phone', 'Veuillez saisir un numéro de téléphone sénégalais valide.');
            isValid = false;
        }

        if (!isPasswordStrongEnough(password)) {
            setFieldError(form, 'password', 'Le mot de passe doit contenir 8 caractères minimum, une lettre et un chiffre.');
            isValid = false;
        }

        if (password !== passwordConfirm) {
            setFieldError(form, 'password_confirm', 'Les mots de passe ne correspondent pas.');
            isValid = false;
        }

        if (!isValid) {
            event.preventDefault();
        }
    });
}

/**
 * Validation côté client du formulaire de connexion.
 */
function initLoginFormValidation() {
    const form = document.getElementById('loginForm');

    if (!form) {
        return;
    }

    form.addEventListener('submit', function (event) {
        clearFieldErrors(form);

        let isValid = true;
        const data = new FormData(form);
        const email = (data.get('email') || '').toString().trim();
        const password = (data.get('password') || '').toString();

        if (!EMAIL_PATTERN.test(email)) {
            setFieldError(form, 'email', 'Veuillez saisir une adresse e-mail valide.');
            isValid = false;
        }

        if (password.length === 0) {
            setFieldError(form, 'password', 'Veuillez saisir votre mot de passe.');
            isValid = false;
        }

        if (!isValid) {
            event.preventDefault();
        }
    });
}
