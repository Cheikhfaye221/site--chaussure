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
    initNotificationDropdown();
    initConfirmDialogs();
    initAvailabilityDurationToggle();
    initAvailabilityDayHighlight();
    initBookingForm();
    initMedicalTabs();
    initPrescriptionForm();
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
 * Les avertissements médicaux persistants (ex. bannière d'allergie) ne
 * sont volontairement jamais masqués automatiquement : ils doivent
 * rester visibles en permanence, quelle que soit la durée de consultation
 * de la page.
 */
function initAutoHideAlerts() {
    const alerts = document.querySelectorAll('.alert:not(.medical-allergy-banner)');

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
 * Ouvre / ferme le menu déroulant des notifications, et le referme si
 * l'utilisateur clique en dehors.
 */
function initNotificationDropdown() {
    const button = document.getElementById('notificationBellButton');
    const dropdown = document.getElementById('notificationDropdown');

    if (!button || !dropdown) {
        return;
    }

    button.addEventListener('click', function (event) {
        event.stopPropagation();
        const isOpen = dropdown.classList.toggle('is-open');
        button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    document.addEventListener('click', function (event) {
        if (!dropdown.contains(event.target) && event.target !== button) {
            dropdown.classList.remove('is-open');
            button.setAttribute('aria-expanded', 'false');
        }
    });
}

/**
 * Demande une confirmation avant de soumettre un formulaire ou de
 * cliquer un bouton marqué [data-confirm] (ex. annulation d'un
 * rendez-vous), afin d'éviter les clics accidentels.
 */
function initConfirmDialogs() {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('button[data-confirm]').forEach(function (button) {
        button.addEventListener('click', function (event) {
            if (!window.confirm(button.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });
}

/**
 * Affiche/masque le champ de durée personnalisée sur le formulaire des
 * disponibilités du médecin, selon le choix effectué dans le menu.
 */
function initAvailabilityDurationToggle() {
    const select = document.getElementById('consultation_duration');
    const customInput = document.getElementById('custom_duration');

    if (!select || !customInput) {
        return;
    }

    const toggle = function () {
        customInput.classList.toggle('is-hidden', select.value !== 'custom');
    };

    select.addEventListener('change', toggle);
    toggle();
}

/**
 * Met en surbrillance visuelle une carte "jour" du formulaire de
 * disponibilités lorsque la case "Disponible" est cochée/décochée.
 */
function initAvailabilityDayHighlight() {
    document.querySelectorAll('.availability-day-card').forEach(function (card) {
        const toggle = card.querySelector('.availability-toggle');

        if (!toggle) {
            return;
        }

        toggle.addEventListener('change', function () {
            card.classList.toggle('is-available', toggle.checked);
        });
    });
}

/**
 * Gère le formulaire de prise de rendez-vous : chargement dynamique des
 * créneaux disponibles pour la date choisie, sélection d'un créneau, et
 * mise à jour du récapitulatif avant confirmation.
 *
 * IMPORTANT : ceci est uniquement un confort d'utilisation. Le serveur
 * revérifie systématiquement, de façon indépendante, que le créneau
 * choisi est réellement disponible avant d'enregistrer le rendez-vous.
 */
function initBookingForm() {
    const dateInput = document.getElementById('appointment_date');
    const slotsContainer = document.getElementById('slotsContainer');
    const selectedStartTimeInput = document.getElementById('selectedStartTime');
    const confirmButton = document.getElementById('confirmBookingButton');
    const reasonInput = document.getElementById('reason');
    const recapDate = document.getElementById('recapDate');
    const recapTime = document.getElementById('recapTime');
    const recapReason = document.getElementById('recapReason');

    if (!dateInput || !slotsContainer) {
        return;
    }

    const doctorId = dateInput.getAttribute('data-doctor-id');
    const slotsUrl = dateInput.getAttribute('data-slots-url');

    function updateRecap() {
        if (recapDate) {
            recapDate.textContent = dateInput.value
                ? new Date(dateInput.value + 'T00:00:00').toLocaleDateString('fr-FR', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })
                : '—';
        }
        if (recapTime) {
            recapTime.textContent = selectedStartTimeInput.value || '—';
        }
        if (recapReason && reasonInput) {
            recapReason.textContent = reasonInput.value.trim() !== '' ? reasonInput.value.trim() : '—';
        }
        if (confirmButton) {
            confirmButton.disabled = !dateInput.value || !selectedStartTimeInput.value;
        }
    }

    function selectSlot(button) {
        slotsContainer.querySelectorAll('.slot-button').forEach(function (btn) {
            btn.classList.remove('is-selected');
        });
        button.classList.add('is-selected');
        selectedStartTimeInput.value = button.getAttribute('data-time');
        updateRecap();
    }

    function loadSlots() {
        selectedStartTimeInput.value = '';
        updateRecap();
        slotsContainer.innerHTML = '<p class="field-hint">Chargement des créneaux disponibles...</p>';

        if (!dateInput.value) {
            return;
        }

        const url = slotsUrl + '?doctor_id=' + encodeURIComponent(doctorId) + '&date=' + encodeURIComponent(dateInput.value);

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                slotsContainer.innerHTML = '';

                if (!data.success) {
                    slotsContainer.innerHTML = '<p class="alert alert-error">' + escapeHtml(data.message || 'Une erreur est survenue.') + '</p>';
                    return;
                }

                if (!data.slots || data.slots.length === 0) {
                    slotsContainer.innerHTML = '<p class="alert alert-info">Ce médecin n\'a aucune disponibilité à cette date.</p>';
                    return;
                }

                data.slots.forEach(function (slot) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'slot-button';
                    button.textContent = slot;
                    button.setAttribute('data-time', slot);
                    button.addEventListener('click', function () {
                        selectSlot(button);
                    });
                    slotsContainer.appendChild(button);
                });
            })
            .catch(function () {
                slotsContainer.innerHTML = '<p class="alert alert-error">Impossible de charger les créneaux pour le moment.</p>';
            });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    dateInput.addEventListener('change', loadSlots);
    if (reasonInput) {
        reasonInput.addEventListener('input', updateRecap);
    }

    loadSlots();
}

/**
 * Gère les onglets du dossier médical (Résumé / Consultations /
 * Antécédents / Allergies / Documents) sans rechargement de page.
 * Fonctionne indépendamment sur chaque bloc .medical-tabs présent.
 */
function initMedicalTabs() {
    document.querySelectorAll('.medical-tabs').forEach(function (tabsContainer) {
        const buttons = tabsContainer.querySelectorAll('.medical-tabs-nav button[data-tab]');
        const panels = tabsContainer.querySelectorAll('.medical-tab-panel[data-tab-panel]');

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                const target = button.getAttribute('data-tab');

                buttons.forEach(function (btn) {
                    btn.classList.toggle('is-active', btn === button);
                });
                panels.forEach(function (panel) {
                    panel.classList.toggle('is-active', panel.getAttribute('data-tab-panel') === target);
                });
            });
        });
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

/**
 * Formulaire d'ordonnance : ajout / suppression dynamique de lignes
 * de médicaments. Aucune suggestion de médicament n'est proposée.
 */
function initPrescriptionForm() {
    const form = document.getElementById('prescriptionForm');
    const rowsContainer = document.getElementById('medicationRows');
    const addButton = document.getElementById('addMedicationBtn');
    const template = document.getElementById('medicationRowTemplate');

    if (!form || !rowsContainer || !addButton || !template) {
        return;
    }

    let nextIndex = rowsContainer.querySelectorAll('.medication-row').length;

    function renumberLegends() {
        rowsContainer.querySelectorAll('.medication-row').forEach(function (row, index) {
            const legend = row.querySelector('legend');
            if (legend) {
                legend.textContent = 'Médicament ' + (index + 1);
            }
        });
    }

    function updateRemoveButtons() {
        const rows = rowsContainer.querySelectorAll('.medication-row');
        rows.forEach(function (row) {
            const button = row.querySelector('.btn-remove-med');
            if (!button) {
                return;
            }
            button.disabled = rows.length <= 1;
            button.style.visibility = rows.length <= 1 ? 'hidden' : 'visible';
        });
    }

    addButton.addEventListener('click', function () {
        const html = template.innerHTML
            .replace(/__INDEX__/g, String(nextIndex))
            .replace(/__NUM__/g, String(rowsContainer.querySelectorAll('.medication-row').length + 1));

        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        const row = wrapper.firstElementChild;
        if (!row) {
            return;
        }

        rowsContainer.appendChild(row);
        nextIndex += 1;
        renumberLegends();
        updateRemoveButtons();

        const firstInput = row.querySelector('input');
        if (firstInput) {
            firstInput.focus();
        }
    });

    rowsContainer.addEventListener('click', function (event) {
        const button = event.target.closest('.btn-remove-med');
        if (!button || !rowsContainer.contains(button)) {
            return;
        }

        const rows = rowsContainer.querySelectorAll('.medication-row');
        if (rows.length <= 1) {
            return;
        }

        const row = button.closest('.medication-row');
        if (row) {
            row.remove();
            renumberLegends();
            updateRemoveButtons();
        }
    });

    updateRemoveButtons();
}
