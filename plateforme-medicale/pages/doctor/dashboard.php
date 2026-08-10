<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

start_session_if_needed();
requireRole('doctor');

$pageTitle = 'Espace médecin';
$lastName = $_SESSION['user_last_name'] ?? '';

require __DIR__ . '/../../includes/header.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace médecin</span>
            <h1>Bienvenue Dr <?php echo e($lastName); ?></h1>
            <p>Voici votre espace professionnel MediCare Sénégal.</p>
        </div>

        <div class="dashboard-grid">
            <article class="dashboard-card">
                <div class="dashboard-card-icon" aria-hidden="true">&#128197;</div>
                <h2>Rendez-vous</h2>
                <p>Consultez et gérez les rendez-vous de vos patients.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </article>

            <article class="dashboard-card">
                <div class="dashboard-card-icon" aria-hidden="true">&#129658;</div>
                <h2>Patients</h2>
                <p>Retrouvez la liste de vos patients et leur suivi.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </article>

            <article class="dashboard-card">
                <div class="dashboard-card-icon" aria-hidden="true">&#128100;</div>
                <h2>Mon profil</h2>
                <p>Gérez vos informations professionnelles.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </article>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';
