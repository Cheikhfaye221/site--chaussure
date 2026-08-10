<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

start_session_if_needed();
requireRole('admin');

$pdo = getPDOConnection();

$pendingCountStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total FROM doctor_profiles WHERE verification_status = 'pending'"
);
$pendingCountStmt->execute();
$pendingCount = (int) ($pendingCountStmt->fetch()['total'] ?? 0);

$pageTitle = 'Espace administrateur';

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace administrateur</span>
            <h1>Bienvenue Administrateur</h1>
            <p>Voici votre espace de gestion MediCare Sénégal.</p>
        </div>

        <?php if ($pendingCount > 0): ?>
            <div class="alert alert-info">
                <?php echo $pendingCount; ?> profil(s) médecin en attente de vérification.
            </div>
        <?php endif; ?>

        <div class="dashboard-grid">
            <a href="<?php echo BASE_URL; ?>/pages/admin/doctors.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#129657;</div>
                <h2>Médecins</h2>
                <p>Consultez, validez ou refusez les profils des médecins.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>

            <button type="button" class="dashboard-card dashboard-card-action" data-coming-soon="La liste des patients sera bientôt disponible.">
                <div class="dashboard-card-icon" aria-hidden="true">&#129658;</div>
                <h2>Patients</h2>
                <p>Consultez la liste des patients inscrits.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </button>

            <button type="button" class="dashboard-card dashboard-card-action" data-coming-soon="La gestion des utilisateurs sera bientôt disponible.">
                <div class="dashboard-card-icon" aria-hidden="true">&#9881;</div>
                <h2>Utilisateurs</h2>
                <p>Gérez l'ensemble des comptes de la plateforme.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </button>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';
