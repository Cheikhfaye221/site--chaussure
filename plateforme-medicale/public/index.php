<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Accueil';

require __DIR__ . '/../includes/header.php';

$userIsLoggedIn = isLoggedIn();
$primaryCtaUrl = $userIsLoggedIn
    ? getDashboardUrlForRole(currentUserRole())
    : BASE_URL . '/pages/login.php';
?>
<section class="hero" id="accueil">
    <div class="container hero-inner">
        <div class="hero-content">
            <span class="badge">Plateforme médicale du Sénégal</span>
            <h1>MediCare <span class="logo-accent">Sénégal</span></h1>
            <p class="hero-subtitle">
                La solution numérique moderne qui connecte les patients aux cabinets
                médicaux et cliniques, pour un accès aux soins plus simple, plus rapide
                et plus sûr.
            </p>
            <div class="hero-actions">
                <a href="<?php echo $primaryCtaUrl; ?>" class="btn btn-primary btn-lg">
                    Prendre rendez-vous
                </a>
                <?php if ($userIsLoggedIn): ?>
                    <a href="<?php echo getDashboardUrlForRole(currentUserRole()); ?>" class="btn btn-outline btn-lg">
                        Mon espace
                    </a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>/pages/login.php" class="btn btn-outline btn-lg">
                        Se connecter
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="advantages" id="avantages">
    <div class="container">
        <div class="section-heading">
            <span class="eyebrow">Pourquoi MediCare Sénégal</span>
            <h2>Une plateforme pensée pour les patients et les professionnels de santé</h2>
            <p>
                Nous construisons une solution fiable, sécurisée et évolutive au service
                de la santé au Sénégal.
            </p>
        </div>

        <div class="cards-grid">
            <article class="card">
                <div class="card-icon" aria-hidden="true">&#128274;</div>
                <h3>Données sécurisées</h3>
                <p>
                    Vos informations personnelles et médicales sont protégées grâce à des
                    pratiques de sécurité rigoureuses.
                </p>
            </article>

            <article class="card">
                <div class="card-icon" aria-hidden="true">&#9200;</div>
                <h3>Accès simplifié</h3>
                <p>
                    Une interface claire et intuitive pour accéder facilement aux services
                    de santé, où que vous soyez.
                </p>
            </article>

            <article class="card">
                <div class="card-icon" aria-hidden="true">&#127973;</div>
                <h3>Cabinets &amp; cliniques</h3>
                <p>
                    Une plateforme conçue pour accompagner les cabinets médicaux et les
                    cliniques dans leur transition numérique.
                </p>
            </article>

            <article class="card">
                <div class="card-icon" aria-hidden="true">&#128241;</div>
                <h3>Multi-appareils</h3>
                <p>
                    Une expérience fluide et responsive, adaptée aux smartphones, tablettes
                    et ordinateurs.
                </p>
            </article>

            <article class="card">
                <div class="card-icon" aria-hidden="true">&#129309;</div>
                <h3>Confidentialité</h3>
                <p>
                    Le respect du secret médical et de la vie privée est au cœur de notre
                    conception.
                </p>
            </article>

            <article class="card">
                <div class="card-icon" aria-hidden="true">&#128200;</div>
                <h3>Évolutif</h3>
                <p>
                    Une architecture claire et maintenable, conçue pour accueillir de
                    nouvelles fonctionnalités au fil du temps.
                </p>
            </article>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../includes/footer.php';
