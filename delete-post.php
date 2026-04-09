<?php
require_once 'auth.php';

$postId = (int) ($_GET['id'] ?? 0);
if ($postId <= 0) {
    header('Location: index.php');
    exit();
}

$stmt = $pdo->prepare('SELECT id, utilisateur_id FROM publications WHERE id = ?');
$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post) {
    flash_set('flash_error', 'Publication introuvable.');
    header('Location: index.php');
    exit();
}

$ownerId = (int) $post['utilisateur_id'];
if ($ownerId !== (int) $_SESSION['user_id']) {
    flash_set('flash_error', 'Action non autorisee.');
    header('Location: profil.php?id=' . $ownerId);
    exit();
}

$deleteStmt = $pdo->prepare('DELETE FROM publications WHERE id = ?');
$deleteStmt->execute([$postId]);

flash_set('flash', 'Publication supprimee.');
header('Location: profil.php?id=' . $ownerId);
exit();
