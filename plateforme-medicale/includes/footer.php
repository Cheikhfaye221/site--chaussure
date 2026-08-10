<?php
if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}
?>
    </main>

    <footer class="site-footer" id="contact">
        <div class="container footer-inner">
            <div class="footer-brand">
                <span class="logo-icon" aria-hidden="true">&#9877;</span>
                <p>MediCare <span class="logo-accent">Sénégal</span></p>
                <p class="footer-text">
                    La plateforme numérique qui simplifie l'accès aux soins de santé
                    pour les patients et les professionnels de santé au Sénégal.
                </p>
            </div>

            <div class="footer-links">
                <h3>Liens utiles</h3>
                <ul>
                    <li><a href="<?php echo BASE_URL; ?>/public/index.php">Accueil</a></li>
                    <?php if (!empty($userIsLoggedIn)): ?>
                        <li><a href="<?php echo getDashboardUrlForRole($currentUserRole ?? null); ?>">Mon espace</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/pages/logout.php">Déconnexion</a></li>
                    <?php else: ?>
                        <li><a href="<?php echo BASE_URL; ?>/pages/login.php">Se connecter</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/pages/register.php">Créer un compte</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="footer-contact">
                <h3>Contact</h3>
                <ul>
                    <li>Dakar, Sénégal</li>
                    <li>contact@medicare-senegal.sn</li>
                    <li>+221 33 000 00 00</li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> MediCare Sénégal. Tous droits réservés.</p>
        </div>
    </footer>

    <script src="<?php echo BASE_URL; ?>/public/js/script.js"></script>
</body>
</html>
