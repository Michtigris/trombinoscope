<?php
require_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

if (!csrf_validate($_POST['csrf_token'] ?? '')) {
    flash_set('flash_error', 'Jeton de securite invalide.');
    header('Location: index.php');
    exit();
}

$profilId = (int) ($_POST['profil_id'] ?? 0);
$contenu = trim($_POST['contenu'] ?? '');
$userId = (int) $_SESSION['user_id'];

if ($profilId <= 0) {
    $profilId = $userId;
}

if ($userId !== $profilId) {
    flash_set('flash_error', 'Action non autorisee.');
    header('Location: profil.php?id=' . $profilId);
    exit();
}

if ($contenu === '') {
    flash_set('flash_error', 'Le contenu de la publication est obligatoire.');
    header('Location: profil.php?id=' . $profilId);
    exit();
}

$stmt = $pdo->prepare('INSERT INTO publications (utilisateur_id, contenu) VALUES (?, ?)');
$stmt->execute([$userId, $contenu]);

flash_set('flash', 'Publication ajoutee.');
header('Location: profil.php?id=' . $profilId);
exit();
