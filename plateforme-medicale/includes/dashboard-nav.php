<?php

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Navigation secondaire commune aux espaces patient, médecin et
 * administrateur. Les liens affichés dépendent uniquement du rôle
 * de l'utilisateur connecté (jamais d'une donnée du formulaire/URL).
 */

$dashboardNavRole = currentUserRole();

$dashboardNavItems = match ($dashboardNavRole) {
    'patient' => [
        ['label' => 'Tableau de bord', 'url' => BASE_URL . '/pages/patient/dashboard.php'],
        ['label' => 'Trouver un médecin', 'url' => BASE_URL . '/pages/patient/doctors.php'],
        ['label' => 'Mes rendez-vous', 'url' => BASE_URL . '/pages/patient/appointments.php'],
        ['label' => 'Mon dossier médical', 'url' => BASE_URL . '/pages/patient/medical-record.php'],
        ['label' => 'Mes ordonnances', 'url' => BASE_URL . '/pages/patient/prescriptions.php'],
        ['label' => 'Mon profil', 'url' => BASE_URL . '/pages/patient/profile.php'],
    ],
    'doctor' => [
        ['label' => 'Tableau de bord', 'url' => BASE_URL . '/pages/doctor/dashboard.php'],
        ['label' => 'Mes rendez-vous', 'url' => BASE_URL . '/pages/doctor/appointments.php'],
        ['label' => 'Mes consultations', 'url' => BASE_URL . '/pages/doctor/consultations.php'],
        ['label' => 'Mes ordonnances', 'url' => BASE_URL . '/pages/doctor/prescriptions.php'],
        ['label' => 'Mes disponibilités', 'url' => BASE_URL . '/pages/doctor/availability.php'],
        ['label' => 'Mon profil', 'url' => BASE_URL . '/pages/doctor/profile.php'],
    ],
    'admin' => [
        ['label' => 'Tableau de bord', 'url' => BASE_URL . '/pages/admin/dashboard.php'],
        ['label' => 'Médecins', 'url' => BASE_URL . '/pages/admin/doctors.php'],
    ],
    default => [],
};

$dashboardNavCurrentFile = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');

// Pages liées : activer le lien parent dans la sous-navigation.
$dashboardNavActiveAliases = [
    'view-prescription.php'  => 'prescriptions.php',
    'edit-prescription.php'  => 'prescriptions.php',
    'create-prescription.php'=> 'prescriptions.php',
    'edit-consultation.php'  => 'consultations.php',
    'create-consultation.php'=> 'consultations.php',
    'patient-record.php'     => 'consultations.php',
];
$dashboardNavActiveFile = $dashboardNavActiveAliases[$dashboardNavCurrentFile] ?? $dashboardNavCurrentFile;
?>
<?php if (!empty($dashboardNavItems)): ?>
<nav class="dashboard-subnav" aria-label="Navigation de l'espace">
    <div class="container">
        <ul>
            <?php foreach ($dashboardNavItems as $item): ?>
                <li>
                    <a
                        href="<?php echo e($item['url']); ?>"
                        class="<?php echo basename($item['url']) === $dashboardNavActiveFile ? 'is-active' : ''; ?>"
                    ><?php echo e($item['label']); ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</nav>
<?php endif; ?>
