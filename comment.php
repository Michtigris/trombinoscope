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

$postId = (int) ($_POST['post_id'] ?? 0);
$contenu = trim($_POST['contenu'] ?? '');

if ($postId <= 0 || $contenu === '') {
    flash_set('flash_error', 'Commentaire invalide.');
    header('Location: index.php');
    exit();
}

$postStmt = $pdo->prepare('SELECT id, utilisateur_id FROM publications WHERE id = ?');
$postStmt->execute([$postId]);
$post = $postStmt->fetch();

if (!$post) {
    flash_set('flash_error', 'Publication introuvable.');
    header('Location: index.php');
    exit();
}

$insertStmt = $pdo->prepare('INSERT INTO commentaires (publication_id, utilisateur_id, contenu) VALUES (?, ?, ?)');
$insertStmt->execute([$postId, (int) $_SESSION['user_id'], $contenu]);

flash_set('flash', 'Commentaire ajoute.');
header('Location: profil.php?id=' . (int) $post['utilisateur_id']);
exit();
