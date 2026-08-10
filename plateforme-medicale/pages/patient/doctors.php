<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/appointments.php';

start_session_if_needed();
requireRole('patient');

$pdo = getPDOConnection();

$pageTitle = 'Trouver un médecin';

$filters = [
    'name'      => clean_input((string) ($_GET['name'] ?? '')),
    'specialty' => clean_input((string) ($_GET['specialty'] ?? '')),
    'city'      => clean_input((string) ($_GET['city'] ?? '')),
    'clinic'    => clean_input((string) ($_GET['clinic'] ?? '')),
];

$conditions = ["u.role = 'doctor'", "d.verification_status = 'verified'"];
$params = [];

if ($filters['name'] !== '') {
    $conditions[] = "CONCAT(u.first_name, ' ', u.last_name) LIKE :name";
    $params['name'] = '%' . $filters['name'] . '%';
}

if ($filters['specialty'] !== '') {
    $conditions[] = 'd.specialty LIKE :specialty';
    $params['specialty'] = '%' . $filters['specialty'] . '%';
}

if ($filters['city'] !== '') {
    $conditions[] = 'd.city LIKE :city';
    $params['city'] = '%' . $filters['city'] . '%';
}

if ($filters['clinic'] !== '') {
    $conditions[] = 'd.clinic_name LIKE :clinic';
    $params['clinic'] = '%' . $filters['clinic'] . '%';
}

$whereClause = implode(' AND ', $conditions);

$stmt = $pdo->prepare(
    "SELECT u.id, u.first_name, u.last_name,
            d.specialty, d.clinic_name, d.city, d.years_of_experience, d.profile_photo
     FROM users u
     INNER JOIN doctor_profiles d ON d.user_id = u.id
     WHERE {$whereClause}
     ORDER BY u.first_name ASC, u.last_name ASC"
);
$stmt->execute($params);
$doctors = $stmt->fetchAll();

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace patient</span>
            <h1>Trouver un médecin</h1>
            <p>Recherchez un médecin vérifié parmi nos professionnels de santé partenaires.</p>
        </div>

        <form method="get" action="<?php echo BASE_URL; ?>/pages/patient/doctors.php" class="doctor-search-form">
            <div class="form-group">
                <label for="name">Nom du médecin</label>
                <input type="text" id="name" name="name" value="<?php echo e($filters['name']); ?>" placeholder="Ex : Sow">
            </div>
            <div class="form-group">
                <label for="specialty">Spécialité</label>
                <input type="text" id="specialty" name="specialty" value="<?php echo e($filters['specialty']); ?>" placeholder="Ex : Cardiologie">
            </div>
            <div class="form-group">
                <label for="city">Ville</label>
                <input type="text" id="city" name="city" value="<?php echo e($filters['city']); ?>" placeholder="Ex : Dakar">
            </div>
            <div class="form-group">
                <label for="clinic">Cabinet / clinique</label>
                <input type="text" id="clinic" name="clinic" value="<?php echo e($filters['clinic']); ?>" placeholder="Ex : Clinique du Plateau">
            </div>
            <div class="form-group doctor-search-actions">
                <button type="submit" class="btn btn-primary">Rechercher</button>
                <a href="<?php echo BASE_URL; ?>/pages/patient/doctors.php" class="btn btn-outline">Réinitialiser</a>
            </div>
        </form>

        <p class="doctor-search-count"><?php echo count($doctors); ?> médecin(s) trouvé(s).</p>

        <?php if (empty($doctors)): ?>
            <div class="alert alert-info">Aucun médecin vérifié ne correspond à votre recherche pour le moment.</div>
        <?php else: ?>
            <div class="cards-grid doctor-search-grid">
                <?php foreach ($doctors as $doctor): ?>
                    <article class="card doctor-search-card">
                        <img
                            class="profile-avatar profile-avatar-sm"
                            src="<?php echo e(profile_photo_url($doctor['profile_photo'])); ?>"
                            alt="Photo de profil"
                        >
                        <h3>Dr <?php echo e($doctor['first_name'] . ' ' . $doctor['last_name']); ?></h3>
                        <span class="badge badge-success">Vérifié</span>
                        <ul class="doctor-admin-info-list">
                            <li><strong>Spécialité :</strong> <?php echo e($doctor['specialty'] ?? 'Non renseignée'); ?></li>
                            <li><strong>Cabinet :</strong> <?php echo e($doctor['clinic_name'] ?? 'Non renseigné'); ?></li>
                            <li><strong>Ville :</strong> <?php echo e($doctor['city'] ?? 'Non renseignée'); ?></li>
                            <li><strong>Expérience :</strong> <?php echo $doctor['years_of_experience'] !== null ? e((string) $doctor['years_of_experience']) . ' an(s)' : 'Non renseignée'; ?></li>
                        </ul>
                        <div class="doctor-search-card-actions">
                            <a href="<?php echo BASE_URL; ?>/pages/patient/doctor-profile.php?id=<?php echo (int) $doctor['id']; ?>" class="btn btn-outline btn-sm">Voir le profil</a>
                            <a href="<?php echo BASE_URL; ?>/pages/patient/book-appointment.php?doctor_id=<?php echo (int) $doctor['id']; ?>" class="btn btn-primary btn-sm">Prendre rendez-vous</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';
