<?php
// upload.php : tout est dans ce seul fichier (PHP en haut, formulaire HTML en bas)

$dossier = __DIR__ . '/uploads/';   // dossier où les fichiers seront copiés
$messages = [];                     // les messages affichés à l'utilisateur

// Ce bloc ne s'exécute que lorsque le formulaire a été envoyé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // On crée le dossier "uploads" s'il n'existe pas encore
    if (!is_dir($dossier)) {
        mkdir($dossier, 0755, true);
    }

    // Plusieurs fichiers possibles : on récupère la liste des noms
    $noms = $_FILES['fichiers']['name'] ?? [];

    if (empty($noms)) {
        $messages[] = 'Aucun fichier reçu (fichier trop gros ?).';
    }

    // On traite les fichiers un par un
    foreach ($noms as $i => $nom) {
        $nom = basename($nom);                          // enlève un éventuel chemin dans le nom
        $temporaire = $_FILES['fichiers']['tmp_name'][$i];
        $taille = $_FILES['fichiers']['size'][$i];
        $erreur = $_FILES['fichiers']['error'][$i];

        // Aucun fichier choisi
        if ($erreur === UPLOAD_ERR_NO_FILE) {
            $messages[] = 'Merci de choisir un fichier.';
        }
        // Problème pendant l'envoi
        elseif ($erreur !== UPLOAD_ERR_OK) {
            $messages[] = "$nom : erreur pendant l'envoi.";
        }
        // Restriction : taille maximum de 10 Mo
        elseif ($taille > 10 * 1024 * 1024) {
            $messages[] = "$nom : fichier trop gros (10 Mo maximum).";
        }
        // Restriction : PDF uniquement (on regarde l'extension ET le vrai type du fichier)
        elseif (strtolower(pathinfo($nom, PATHINFO_EXTENSION)) !== 'pdf' || mime_content_type($temporaire) !== 'application/pdf') {
            $messages[] = "$nom : seuls les fichiers PDF sont acceptés.";
        }
        // Tout est bon : on copie le fichier sur le serveur
        // (uniqid() devant le nom évite d'écraser un fichier qui porterait le même nom)
        elseif (move_uploaded_file($temporaire, $dossier . uniqid() . '-' . $nom)) {
            $messages[] = "$nom : envoyé avec succès.";
        }
        else {
            $messages[] = "$nom : impossible de copier le fichier.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Upload de fichiers</title>
</head>
<body>
    <h1>Envoyer des fichiers</h1>

    <?php foreach ($messages as $message): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endforeach; ?>

    <!-- enctype="multipart/form-data" est obligatoire pour envoyer des fichiers -->
    <form method="post" enctype="multipart/form-data">
        <!-- "fichiers[]" et "multiple" permettent de choisir plusieurs fichiers -->
        <input type="file" name="fichiers[]" accept=".pdf" multiple>
        <button type="submit">Upload</button>
    </form>
</body>
</html>
