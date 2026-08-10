<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

start_session_if_needed();
requireRole('admin');

$pdo = getPDOConnection();
$pageTitle = 'Médecins';

// Actions autorisées et statut correspondant : liste blanche stricte.
// Un médecin ne peut jamais influencer cette valeur : cette page n'est
// accessible qu'aux administrateurs (requireRole('admin') ci-dessus),
// et aucune autre page de l'application n'écrit ces colonnes.
const DOCTOR_VERIFICATION_ACTIONS = [
    'validate' => 'verified',
    'reject'   => 'rejected',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash_message('error', 'Session invalide. Veuillez réessayer.');
        redirect(BASE_URL . '/pages/admin/doctors.php');
    }

    $doctorUserId = (int) ($_POST['doctor_user_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    if ($doctorUserId > 0 && isset(DOCTOR_VERIFICATION_ACTIONS[$action])) {
        $newStatus = DOCTOR_VERIFICATION_ACTIONS[$action];

        $stmt = $pdo->prepare(
            'UPDATE doctor_profiles
             SET verification_status = :status, verified_by = :admin_id, verified_at = NOW()
             WHERE user_id = :doctor_id'
        );
        $stmt->execute([
            'status'    => $newStatus,
            'admin_id'  => currentUserId(),
            'doctor_id' => $doctorUserId,
        ]);

        if ($stmt->rowCount() > 0) {
            set_flash_message(
                'success',
                $newStatus === 'verified' ? 'Le profil du médecin a été validé.' : 'Le profil du médecin a été refusé.'
            );
        } else {
            set_flash_message('error', 'Médecin introuvable.');
        }
    } else {
        set_flash_message('error', 'Action invalide.');
    }

    redirect(BASE_URL . '/pages/admin/doctors.php');
}

$doctorsStmt = $pdo->prepare(
    'SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.created_at,
            d.specialty, d.professional_number, d.clinic_name, d.professional_address,
            d.city, d.description, d.years_of_experience, d.profile_photo,
            d.account_status, d.verification_status
     FROM users u
     INNER JOIN doctor_profiles d ON d.user_id = u.id
     WHERE u.role = "doctor"
     ORDER BY u.created_at DESC'
);
$doctorsStmt->execute();
$doctors = $doctorsStmt->fetchAll();

$csrfToken = generate_csrf_token();

$verificationBadges = [
    'pending'  => ['label' => 'En attente', 'class' => 'badge-warning'],
    'verified' => ['label' => 'Vérifié', 'class' => 'badge-success'],
    'rejected' => ['label' => 'Refusé', 'class' => 'badge-danger'],
];

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Administration</span>
            <h1>Médecins inscrits</h1>
            <p><?php echo count($doctors); ?> médecin(s) enregistré(s) sur la plateforme.</p>
        </div>

        <?php if (empty($doctors)): ?>
            <div class="alert alert-info">Aucun médecin n'est inscrit pour le moment.</div>
        <?php else: ?>
            <div class="doctor-admin-grid">
                <?php foreach ($doctors as $doctor): ?>
                    <?php $status = $doctor['verification_status'] ?? 'pending'; ?>
                    <article class="doctor-admin-card">
                        <div class="doctor-admin-card-head">
                            <img
                                class="profile-avatar profile-avatar-sm"
                                src="<?php echo e(profile_photo_url($doctor['profile_photo'])); ?>"
                                alt="Photo de profil"
                            >
                            <div>
                                <h2>Dr <?php echo e($doctor['first_name'] . ' ' . $doctor['last_name']); ?></h2>
                                <span class="badge <?php echo e($verificationBadges[$status]['class'] ?? 'badge-neutral'); ?>">
                                    <?php echo e($verificationBadges[$status]['label'] ?? $status); ?>
                                </span>
                            </div>
                        </div>

                        <ul class="doctor-admin-info-list">
                            <li><strong>E-mail :</strong> <?php echo e($doctor['email']); ?></li>
                            <li><strong>Téléphone :</strong> <?php echo e($doctor['phone'] ?? '—'); ?></li>
                            <li><strong>Spécialité :</strong> <?php echo e($doctor['specialty'] ?? '—'); ?></li>
                            <li><strong>Cabinet :</strong> <?php echo e($doctor['clinic_name'] ?? '—'); ?></li>
                            <li><strong>Ville :</strong> <?php echo e($doctor['city'] ?? '—'); ?></li>
                            <li><strong>Inscrit le :</strong> <?php echo e(date('d/m/Y', strtotime((string) $doctor['created_at']))); ?></li>
                        </ul>

                        <details class="doctor-admin-details">
                            <summary>Voir le profil complet</summary>
                            <ul class="doctor-admin-info-list">
                                <li><strong>Numéro professionnel :</strong> <?php echo e($doctor['professional_number'] ?? '—'); ?></li>
                                <li><strong>Adresse professionnelle :</strong> <?php echo e($doctor['professional_address'] ?? '—'); ?></li>
                                <li><strong>Années d'expérience :</strong> <?php echo $doctor['years_of_experience'] !== null ? e((string) $doctor['years_of_experience']) : '—'; ?></li>
                                <li><strong>Statut du compte :</strong> <?php echo $doctor['account_status'] === 'active' ? 'Actif' : 'Inactif'; ?></li>
                            </ul>
                            <?php if (!empty($doctor['description'])): ?>
                                <p class="doctor-admin-description"><?php echo e($doctor['description']); ?></p>
                            <?php endif; ?>
                        </details>

                        <div class="doctor-admin-actions">
                            <form method="post" action="<?php echo BASE_URL; ?>/pages/admin/doctors.php">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="doctor_user_id" value="<?php echo (int) $doctor['id']; ?>">
                                <input type="hidden" name="action" value="validate">
                                <button type="submit" class="btn btn-success btn-sm" <?php echo $status === 'verified' ? 'disabled' : ''; ?>>
                                    Valider
                                </button>
                            </form>
                            <form method="post" action="<?php echo BASE_URL; ?>/pages/admin/doctors.php">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="doctor_user_id" value="<?php echo (int) $doctor['id']; ?>">
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="btn btn-danger btn-sm" <?php echo $status === 'rejected' ? 'disabled' : ''; ?>>
                                    Refuser
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';
