<?php

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Logique métier liée au dossier médical, aux consultations et aux
 * documents médicaux.
 *
 * RÈGLES D'AUTORISATION (à respecter strictement dans toutes les pages
 * qui utilisent ces fonctions) :
 * - Un patient ne peut consulter/modifier que SES PROPRES informations
 *   (jamais celles d'un autre patient).
 * - Un médecin ne peut consulter le dossier d'un patient que s'il
 *   possède une relation légitime avec lui (au moins un rendez-vous
 *   actif ou passé), ET seulement si son propre profil est vérifié.
 * - Un médecin ne voit jamais les consultations rédigées par un autre
 *   médecin pour un même patient (confidentialité entre professionnels).
 * - Le rôle "admin" n'a JAMAIS d'accès automatique au contenu médical :
 *   aucune fonction de ce fichier ne prévoit de dérogation pour lui.
 *
 * Aucune donnée médicale (diagnostic, notes, contenu de document...)
 * n'est jamais écrite dans les journaux d'erreurs ni dans audit_logs :
 * seules des métadonnées techniques (qui, quoi, quand) y figurent.
 */

/* =====================================================================
 * DOSSIER MÉDICAL DE BASE (patient_id -> medical_records)
 * ================================================================== */

const BLOOD_GROUP_OPTIONS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

/**
 * Charge le dossier médical de base d'un patient (groupe sanguin,
 * allergies, antécédents, maladies chroniques). Retourne un tableau
 * vide si aucune ligne n'existe encore (le patient pourra la créer en
 * enregistrant son formulaire).
 */
function fetchMedicalRecord(PDO $pdo, int $patientId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, blood_group, allergies, chronic_conditions, medical_history, updated_at
         FROM medical_records
         WHERE patient_id = :patient_id
         LIMIT 1'
    );
    $stmt->execute(['patient_id' => $patientId]);
    $record = $stmt->fetch();

    return $record !== false ? $record : [];
}

/**
 * Crée ou met à jour le dossier médical de base d'un patient (upsert),
 * en ne touchant jamais aux consultations ni aux documents.
 */
function saveMedicalRecord(PDO $pdo, int $patientId, ?string $bloodGroup, ?string $allergies, ?string $chronicConditions, ?string $medicalHistory): void
{
    $pdo->prepare(
        'INSERT INTO medical_records (patient_id, blood_group, allergies, chronic_conditions, medical_history)
         VALUES (:patient_id, :blood_group, :allergies, :chronic_conditions, :medical_history)
         ON DUPLICATE KEY UPDATE
            blood_group = VALUES(blood_group),
            allergies = VALUES(allergies),
            chronic_conditions = VALUES(chronic_conditions),
            medical_history = VALUES(medical_history)'
    )->execute([
        'patient_id'         => $patientId,
        'blood_group'        => $bloodGroup,
        'allergies'          => $allergies,
        'chronic_conditions' => $chronicConditions,
        'medical_history'    => $medicalHistory,
    ]);
}

/* =====================================================================
 * AUTORISATIONS MÉDECIN / PATIENT
 * ================================================================== */

/**
 * Bloque l'accès à une page si l'utilisateur n'est pas un médecin dont
 * le profil a été vérifié par l'administration. Un médecin non vérifié
 * ne peut consulter aucun dossier médical de patient.
 */
function requireVerifiedDoctor(PDO $pdo): void
{
    requireRole('doctor');

    $stmt = $pdo->prepare('SELECT verification_status FROM doctor_profiles WHERE user_id = :id LIMIT 1');
    $stmt->execute(['id' => currentUserId()]);
    $status = $stmt->fetch()['verification_status'] ?? null;

    if ($status !== 'verified') {
        set_flash_message('error', "Votre profil doit être vérifié par l'administration avant d'accéder aux dossiers médicaux des patients.");
        redirect(BASE_URL . '/pages/doctor/dashboard.php');
    }
}

/**
 * Indique si un médecin possède une relation légitime avec un patient,
 * c'est-à-dire s'il existe au moins un rendez-vous (actif ou terminé)
 * entre les deux. Les rendez-vous annulés ou refusés ne comptent pas :
 * ils ne traduisent aucune relation de soin réelle.
 */
function doctorHasRelationshipWithPatient(PDO $pdo, int $doctorId, int $patientId): bool
{
    $stmt = $pdo->prepare(
        "SELECT 1 FROM appointments
         WHERE doctor_id = :doctor_id AND patient_id = :patient_id
           AND status IN ('pending', 'confirmed', 'completed')
         LIMIT 1"
    );
    $stmt->execute(['doctor_id' => $doctorId, 'patient_id' => $patientId]);

    return $stmt->fetch() !== false;
}

/**
 * Vérifie qu'un identifiant de patient correspond bien à un compte
 * "patient" existant. Retourne les informations de base du patient
 * (nom, date de naissance, sexe...) ou null si invalide.
 */
function fetchPatientBasicInfo(PDO $pdo, int $patientId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT u.id, u.first_name, u.last_name, u.phone,
                p.date_of_birth, p.gender
         FROM users u
         LEFT JOIN patient_profiles p ON p.user_id = u.id
         WHERE u.id = :id AND u.role = 'patient'
         LIMIT 1"
    );
    $stmt->execute(['id' => $patientId]);
    $patient = $stmt->fetch();

    return $patient !== false ? $patient : null;
}

/* =====================================================================
 * CONSULTATIONS
 * ================================================================== */

/**
 * Consultations d'un patient, toutes confondues (utilisé par le
 * patient pour consulter son propre historique complet).
 */
function fetchConsultationsForPatient(PDO $pdo, int $patientId): array
{
    $stmt = $pdo->prepare(
        "SELECT c.id, c.consultation_date, c.reason, c.diagnosis, c.treatment_plan, c.follow_up_date,
                u.first_name AS doctor_first_name, u.last_name AS doctor_last_name, d.specialty
         FROM consultations c
         INNER JOIN users u ON u.id = c.doctor_id
         LEFT JOIN doctor_profiles d ON d.user_id = c.doctor_id
         WHERE c.patient_id = :patient_id
         ORDER BY c.consultation_date DESC"
    );
    $stmt->execute(['patient_id' => $patientId]);

    return $stmt->fetchAll();
}

/**
 * Consultations qu'un médecin donné a personnellement rédigées pour un
 * patient donné. Un médecin ne voit jamais les consultations rédigées
 * par un confrère pour ce même patient.
 */
function fetchConsultationsForDoctorAndPatient(PDO $pdo, int $doctorId, int $patientId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, consultation_date, reason, symptoms, clinical_notes, diagnosis, treatment_plan, follow_up_date
         FROM consultations
         WHERE doctor_id = :doctor_id AND patient_id = :patient_id
         ORDER BY consultation_date DESC'
    );
    $stmt->execute(['doctor_id' => $doctorId, 'patient_id' => $patientId]);

    return $stmt->fetchAll();
}

/**
 * Toutes les consultations rédigées par un médecin (vue "Mes
 * consultations"), avec le nom du patient et le statut du rendez-vous
 * lié le cas échéant.
 */
function fetchConsultationsForDoctor(PDO $pdo, int $doctorId, string $searchPatientName = ''): array
{
    $sql = "SELECT c.id, c.consultation_date, c.reason, c.diagnosis, c.patient_id,
                   u.first_name AS patient_first_name, u.last_name AS patient_last_name,
                   a.status AS appointment_status
            FROM consultations c
            INNER JOIN users u ON u.id = c.patient_id
            LEFT JOIN appointments a ON a.id = c.appointment_id
            WHERE c.doctor_id = :doctor_id";
    $params = ['doctor_id' => $doctorId];

    if ($searchPatientName !== '') {
        $sql .= " AND CONCAT(u.first_name, ' ', u.last_name) LIKE :search";
        $params['search'] = '%' . $searchPatientName . '%';
    }

    $sql .= ' ORDER BY c.consultation_date DESC LIMIT 200';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

/**
 * Récupère une consultation précise, uniquement si elle appartient
 * bien au médecin donné (vérifié directement dans la requête SQL, pas
 * seulement en PHP après coup). Retourne null sinon : un médecin ne
 * peut jamais accéder à la consultation d'un confrère par ce biais,
 * même en modifiant un identifiant dans l'URL.
 */
function fetchConsultationForDoctor(PDO $pdo, int $consultationId, int $doctorId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT c.*, CONCAT(u.first_name, \' \', u.last_name) AS patient_name
         FROM consultations c
         INNER JOIN users u ON u.id = c.patient_id
         WHERE c.id = :id AND c.doctor_id = :doctor_id
         LIMIT 1'
    );
    $stmt->execute(['id' => $consultationId, 'doctor_id' => $doctorId]);
    $consultation = $stmt->fetch();

    return $consultation !== false ? $consultation : null;
}

/* =====================================================================
 * DOCUMENTS MÉDICAUX (stockage sécurisé hors dossier public)
 * ================================================================== */

const MEDICAL_DOCUMENT_MAX_SIZE = 5 * 1024 * 1024; // 5 Mo

const MEDICAL_DOCUMENT_ALLOWED_TYPES = [
    'application/pdf' => 'pdf',
    'image/jpeg'       => 'jpg',
    'image/png'        => 'png',
    'image/webp'       => 'webp',
];

const MEDICAL_DOCUMENT_TYPE_LABELS = [
    'lab_result'   => 'Résultat de laboratoire',
    'prescription' => 'Ordonnance',
    'imaging'      => 'Imagerie médicale',
    'report'       => 'Compte rendu',
    'other'        => 'Autre document',
];

/**
 * Chemin absolu du dossier de stockage des documents médicaux, situé
 * hors du dossier public (donc jamais accessible directement via une
 * URL), avec création et protection si nécessaire.
 */
function medical_documents_directory(): string
{
    $dir = dirname(__DIR__) . '/storage/medical_documents';

    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }

    // Filet de sécurité supplémentaire : recrée le .htaccess de blocage
    // s'il venait à manquer (ex. nouvelle installation).
    $htaccessPath = $dir . '/.htaccess';
    if (!is_file($htaccessPath)) {
        file_put_contents(
            $htaccessPath,
            "Require all denied\nDeny from all\n"
        );
    }

    return $dir;
}

/**
 * Traite l'upload sécurisé d'un document médical (PDF ou image).
 * Mêmes principes que pour les photos de profil : type MIME réel
 * vérifié à partir du contenu, taille limitée, nom de fichier
 * entièrement régénéré. Le fichier est stocké hors du dossier public.
 *
 * @return array{stored_name:string,file_name:string,mime_type:string,file_size:int}|null
 */
function handle_medical_document_upload(array $file, array &$errors): ?array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Une erreur est survenue lors de l'envoi du document. Veuillez réessayer.";
        return null;
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        $errors[] = "Une erreur est survenue lors de l'envoi du document. Veuillez réessayer.";
        return null;
    }

    if ($file['size'] <= 0 || $file['size'] > MEDICAL_DOCUMENT_MAX_SIZE) {
        $errors[] = 'Le document ne doit pas dépasser 5 Mo.';
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo !== false ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    if ($mimeType === false || !isset(MEDICAL_DOCUMENT_ALLOWED_TYPES[$mimeType])) {
        $errors[] = 'Formats acceptés : PDF, JPG, JPEG, PNG ou WEBP uniquement.';
        return null;
    }

    // Pour les images, on vérifie en plus qu'il s'agit bien d'une image
    // valide (protection supplémentaire contre les fichiers truqués).
    if ($mimeType !== 'application/pdf' && @getimagesize($file['tmp_name']) === false) {
        $errors[] = 'Le fichier envoyé ne semble pas être une image valide.';
        return null;
    }

    $extension = MEDICAL_DOCUMENT_ALLOWED_TYPES[$mimeType];
    $storedName = bin2hex(random_bytes(20)) . '.' . $extension;
    $destination = medical_documents_directory() . '/' . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $errors[] = "Une erreur est survenue lors de l'enregistrement du document.";
        return null;
    }

    chmod($destination, 0640);

    // Le nom d'origine n'est conservé que pour l'affichage (toujours
    // échappé via e() à l'affichage) : il n'est jamais utilisé comme
    // chemin de fichier sur le disque.
    $originalName = basename((string) ($file['name'] ?? 'document'));

    return [
        'stored_name' => $storedName,
        'file_name'   => mb_substr($originalName, 0, 255),
        'mime_type'   => $mimeType,
        'file_size'   => (int) $file['size'],
    ];
}

/**
 * Récupère un document médical UNIQUEMENT si l'utilisateur courant est
 * autorisé à y accéder :
 * - le patient propriétaire du document ; ou
 * - un médecin vérifié qui a soit déposé ce document, soit une relation
 *   légitime avec le patient concerné.
 * Le rôle admin n'accorde ici aucun accès particulier.
 */
function fetchDocumentWithAuthorization(PDO $pdo, int $documentId, int $userId, string $role): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, patient_id, uploaded_by, consultation_id, document_type, file_name, stored_name, mime_type, file_size
         FROM medical_documents
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $documentId]);
    $document = $stmt->fetch();

    if ($document === false) {
        return null;
    }

    if ($role === 'patient') {
        return ((int) $document['patient_id'] === $userId) ? $document : null;
    }

    if ($role === 'doctor') {
        $doctorStmt = $pdo->prepare('SELECT verification_status FROM doctor_profiles WHERE user_id = :id LIMIT 1');
        $doctorStmt->execute(['id' => $userId]);
        if (($doctorStmt->fetch()['verification_status'] ?? null) !== 'verified') {
            return null;
        }

        if ((int) ($document['uploaded_by'] ?? 0) === $userId) {
            return $document;
        }

        return doctorHasRelationshipWithPatient($pdo, $userId, (int) $document['patient_id']) ? $document : null;
    }

    // Aucun autre rôle (notamment "admin") n'a accès au contenu médical.
    return null;
}

/**
 * Documents accessibles à un médecin pour un patient donné : ceux
 * qu'il a lui-même déposés, ou liés à l'une de ses propres
 * consultations avec ce patient.
 */
function fetchDocumentsForDoctorAndPatient(PDO $pdo, int $doctorId, int $patientId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, document_type, file_name, mime_type, file_size, created_at
         FROM medical_documents
         WHERE patient_id = :patient_id
           AND (uploaded_by = :doctor_id
                OR consultation_id IN (SELECT id FROM consultations WHERE doctor_id = :doctor_id2 AND patient_id = :patient_id2))
         ORDER BY created_at DESC'
    );
    $stmt->execute([
        'patient_id'  => $patientId,
        'doctor_id'   => $doctorId,
        'doctor_id2'  => $doctorId,
        'patient_id2' => $patientId,
    ]);

    return $stmt->fetchAll();
}

/**
 * Tous les documents d'un patient (utilisé par le patient lui-même
 * pour consulter l'ensemble de ses documents).
 */
function fetchDocumentsForPatient(PDO $pdo, int $patientId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, document_type, file_name, mime_type, file_size, created_at
         FROM medical_documents
         WHERE patient_id = :patient_id
         ORDER BY created_at DESC'
    );
    $stmt->execute(['patient_id' => $patientId]);

    return $stmt->fetchAll();
}

/* =====================================================================
 * AUDIT MINIMAL (jamais de contenu médical)
 * ================================================================== */

/**
 * Enregistre un événement d'audit minimal. Ne doit recevoir en
 * paramètre que des métadonnées techniques (type d'action, type et
 * identifiant de ressource) : jamais de diagnostic, de note clinique
 * ou de tout autre contenu médical.
 */
function logAudit(PDO $pdo, int $userId, string $action, string $resourceType, ?int $resourceId = null): void
{
    $pdo->prepare(
        'INSERT INTO audit_logs (user_id, action, resource_type, resource_id) VALUES (:user_id, :action, :resource_type, :resource_id)'
    )->execute([
        'user_id'       => $userId,
        'action'        => $action,
        'resource_type' => $resourceType,
        'resource_id'   => $resourceId,
    ]);
}
