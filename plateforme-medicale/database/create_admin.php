<?php

declare(strict_types=1);

/**
 * Script d'initialisation sécurisé pour créer un compte administrateur.
 *
 * IMPORTANT :
 * - Ce script ne peut être exécuté qu'en ligne de commande (CLI), jamais
 *   depuis un navigateur. Le rôle "admin" ne peut jamais être créé via
 *   le formulaire d'inscription public.
 * - Le mot de passe n'est jamais écrit en clair dans le code : il est
 *   saisi de façon interactive au moment de l'exécution, puis haché
 *   avec password_hash() avant d'être enregistré en base de données.
 *
 * Utilisation (depuis un terminal, à la racine du projet) :
 *     php database/create_admin.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script ne peut être exécuté qu'en ligne de commande.\n");
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

function prompt(string $label): string
{
    echo $label;
    $value = fgets(STDIN);

    return $value === false ? '' : trim($value);
}

/**
 * Demande une valeur sensible (mot de passe) sans l'afficher à l'écran
 * lorsque c'est possible (systèmes de type Unix, dont macOS).
 */
function promptSecret(string $label): string
{
    echo $label;

    $isUnixLike = DIRECTORY_SEPARATOR === '/';

    if ($isUnixLike && shell_exec('command -v stty 2>/dev/null') !== null) {
        shell_exec('stty -echo 2>/dev/null');
        $value = fgets(STDIN);
        shell_exec('stty echo 2>/dev/null');
        echo "\n";
    } else {
        $value = fgets(STDIN);
    }

    return $value === false ? '' : trim($value);
}

echo "=========================================================\n";
echo " MediCare Sénégal — Création d'un compte administrateur\n";
echo "=========================================================\n\n";

$pdo = getPDOConnection();

$firstName = prompt('Prénom : ');
$lastName  = prompt('Nom : ');
$email     = strtolower(prompt('Adresse e-mail : '));
$phone     = prompt('Téléphone : ');

$password        = promptSecret('Mot de passe (8 caractères minimum, lettres et chiffres) : ');
$passwordConfirm = promptSecret('Confirmer le mot de passe : ');

$errors = [];

if ($firstName === '' || $lastName === '') {
    $errors[] = 'Le prénom et le nom sont obligatoires.';
}

if ($email === '' || !is_valid_email($email)) {
    $errors[] = 'Adresse e-mail invalide.';
}

if ($phone === '' || !is_valid_senegal_phone($phone)) {
    $errors[] = 'Numéro de téléphone invalide.';
}

if (!is_strong_password($password)) {
    $errors[] = 'Le mot de passe doit contenir au moins 8 caractères, avec au moins une lettre et un chiffre.';
}

if ($password !== $passwordConfirm) {
    $errors[] = 'Les deux mots de passe saisis ne correspondent pas.';
}

if (!empty($errors)) {
    fwrite(STDERR, "\nImpossible de créer le compte administrateur :\n");
    foreach ($errors as $error) {
        fwrite(STDERR, ' - ' . $error . "\n");
    }
    exit(1);
}

$checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$checkStmt->execute(['email' => $email]);

if ($checkStmt->fetch() !== false) {
    fwrite(STDERR, "\nUn compte existe déjà avec cette adresse e-mail.\n");
    exit(1);
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$insertStmt = $pdo->prepare(
    'INSERT INTO users (first_name, last_name, email, phone, password, role)
     VALUES (:first_name, :last_name, :email, :phone, :password, :role)'
);

$insertStmt->execute([
    'first_name' => $firstName,
    'last_name'  => $lastName,
    'email'      => $email,
    'phone'      => $phone,
    'password'   => $hashedPassword,
    'role'       => 'admin',
]);

echo "\nCompte administrateur créé avec succès pour " . $email . ".\n";
echo "Vous pouvez maintenant vous connecter via la page de connexion.\n";
