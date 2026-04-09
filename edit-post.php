<?php
require_once 'auth.php';

$postId = (int) ($_GET['id'] ?? $_POST['post_id'] ?? 0);
if ($postId <= 0) {
    header('Location: profil.php?id=' . (int) $_SESSION['user_id']);
    exit();
}

$stmt = $pdo->prepare('SELECT id, utilisateur_id, contenu FROM publications WHERE id = ?');
$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post) {
    flash_set('flash_error', 'Publication introuvable.');
    header('Location: profil.php?id=' . (int) $_SESSION['user_id']);
    exit();
}

if ((int) $post['utilisateur_id'] !== (int) $_SESSION['user_id']) {
    flash_set('flash_error', 'Action non autorisee.');
    header('Location: profil.php?id=' . (int) $post['utilisateur_id']);
    exit();
}

$flashError = flash_get('flash_error');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        flash_set('flash_error', 'Jeton de securite invalide.');
        header('Location: edit-post.php?id=' . $postId);
        exit();
    }

    $contenu = trim($_POST['contenu'] ?? '');
    if ($contenu === '') {
        flash_set('flash_error', 'Le contenu ne peut pas etre vide.');
        header('Location: edit-post.php?id=' . $postId);
        exit();
    }

    $updateStmt = $pdo->prepare('UPDATE publications SET contenu = ? WHERE id = ?');
    $updateStmt->execute([$contenu, $postId]);

    flash_set('flash', 'Publication modifiee.');
    header('Location: profil.php?id=' . (int) $_SESSION['user_id']);
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trombinoscope - Modifier une publication</title>
    <link rel="stylesheet" href="./assets/css/style.css">
    <script src="./assets/js/script.js?v=20260326" defer></script>
</head>

<body>

    <nav>
        <a href="index.php" class="nav-logo">trombi<span>.</span></a>
        <button class="nav-toggle" aria-label="Ouvrir le menu">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <ul class="nav-links">
            <li><a href="index.php">Accueil</a></li>
            <li><a href="profil.php?id=<?php echo (int) $_SESSION['user_id']; ?>">Mon profil</a></li>
            <li><a href="logout.php">Deconnexion</a></li>
        </ul>
    </nav>

    <div class="container-sm">
        <?php if ($flashError !== ''): ?>
            <div class="flash flash-error"><?php echo e($flashError); ?></div>
        <?php endif; ?>

        <div class="form-card">
            <div class="form-title">Modifier la publication</div>
            <div class="form-subtitle">Apportez vos corrections puis enregistrez.</div>

            <form action="" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="post_id" value="<?php echo (int) $post['id']; ?>">

                <div class="form-group">
                    <label for="contenu">Contenu</label>
                    <textarea id="contenu" name="contenu" rows="5" required><?php echo e($post['contenu']); ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </form>

            <div class="form-footer">
                <a href="profil.php?id=<?php echo (int) $_SESSION['user_id']; ?>">Annuler</a>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>Trombinoscope &mdash; Projet PHP &copy; <span class="footer-year"></span></p>
        </div>
    </footer>

</body>

</html>