<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

start_session_if_needed();
requireRole('admin');

$pageTitle = 'Espace administrateur';

require __DIR__ . '/../../includes/header.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace administrateur</span>
            <h1>Bienvenue Administrateur</h1>
            <p>Voici votre espace de gestion MediCare Sénégal.</p>
        </div>

        <div class="dashboard-grid">
            <article class="dashboard-card">
                <div class="dashboard-card-icon" aria-hidden="true">&#129657;</div>
                <h2>Médecins</h2>
                <p>Gérez les comptes et les profils des médecins.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </article>

            <article class="dashboard-card">
                <div class="dashboard-card-icon" aria-hidden="true">&#129658;</div>
                <h2>Patients</h2>
                <p>Consultez la liste des patients inscrits.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </article>

            <article class="dashboard-card">
                <div class="dashboard-card-icon" aria-hidden="true">&#9881;</div>
                <h2>Utilisateurs</h2>
                <p>Gérez l'ensemble des comptes de la plateforme.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </article>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';
