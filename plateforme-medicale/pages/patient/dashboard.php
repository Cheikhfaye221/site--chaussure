<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

start_session_if_needed();
requireRole('patient');

$pageTitle = 'Espace patient';
$firstName = $_SESSION['user_first_name'] ?? '';

require __DIR__ . '/../../includes/header.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace patient</span>
            <h1>Bienvenue, <?php echo e($firstName); ?></h1>
            <p>Voici votre espace personnel MediCare Sénégal.</p>
        </div>

        <div class="dashboard-grid">
            <article class="dashboard-card">
                <div class="dashboard-card-icon" aria-hidden="true">&#128197;</div>
                <h2>Mes rendez-vous</h2>
                <p>Consultez, planifiez et gérez vos rendez-vous médicaux.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </article>

            <article class="dashboard-card">
                <div class="dashboard-card-icon" aria-hidden="true">&#128100;</div>
                <h2>Mon profil</h2>
                <p>Consultez et mettez à jour vos informations personnelles.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </article>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';
