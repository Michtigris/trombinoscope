<?php
require_once 'config.php';

$flash = flash_get('flash');
$flashError = flash_get('flash_error');
$profilId = (int) ($_GET['id'] ?? 0);

if ($profilId <= 0) {
    header('Location: index.php');
    exit();
}

$userStmt = $pdo->prepare('SELECT id, prenom, nom, email, specialite, promo, bio, avatar FROM utilisateurs WHERE id = ?');
$userStmt->execute([$profilId]);
$profilUser = $userStmt->fetch();

if (!$profilUser) {
    header('Location: index.php');
    exit();
}

$postsStmt = $pdo->prepare(
    'SELECT p.id, p.utilisateur_id, p.contenu, p.created_at, u.prenom, u.nom
     FROM publications p
     INNER JOIN utilisateurs u ON u.id = p.utilisateur_id
     WHERE p.utilisateur_id = ?
     ORDER BY p.created_at DESC'
);
$postsStmt->execute([$profilId]);
$posts = $postsStmt->fetchAll();

$commentsStmt = $pdo->prepare(
    'SELECT c.id, c.publication_id, c.contenu, c.created_at, u.id AS auteur_id, u.prenom, u.nom
     FROM commentaires c
     INNER JOIN utilisateurs u ON u.id = c.utilisateur_id
     INNER JOIN publications p ON p.id = c.publication_id
     WHERE p.utilisateur_id = ?
     ORDER BY c.created_at ASC'
);
$commentsStmt->execute([$profilId]);
$commentsRows = $commentsStmt->fetchAll();

$commentsByPost = [];
foreach ($commentsRows as $comment) {
    $postId = (int) $comment['publication_id'];
    if (!isset($commentsByPost[$postId])) {
        $commentsByPost[$postId] = [];
    }
    $commentsByPost[$postId][] = $comment;
}

$isLoggedIn = isset($_SESSION['user_id']);
$isOwnerProfile = $isLoggedIn && (int) $_SESSION['user_id'] === $profilId;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trombinoscope - Profil <?php echo e($profilUser['prenom'] . ' ' . $profilUser['nom']); ?></title>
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
            <?php if ($isLoggedIn): ?>
                <li><a href="profil.php?id=<?php echo (int) $_SESSION['user_id']; ?>">Mon profil</a></li>
                <li><a href="logout.php">Deconnexion</a></li>
            <?php else: ?>
                <li><a href="register.php">Inscription</a></li>
                <li><a href="login.php" class="btn-nav">Connexion</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="container">

        <?php if ($flash !== ''): ?>
            <div class="flash flash-success"><?php echo e($flash); ?></div>
        <?php endif; ?>

        <?php if ($flashError !== ''): ?>
            <div class="flash flash-error"><?php echo e($flashError); ?></div>
        <?php endif; ?>

        <div class="profile-header">
            <img class="profile-avatar" src="<?php echo e(avatar_src($profilUser['avatar'] ?? '', 'user-' . (int) $profilUser['id'])); ?>" alt="<?php echo e($profilUser['prenom'] . ' ' . $profilUser['nom']); ?>">
            <div class="profile-info">
                <h1><?php echo e($profilUser['prenom'] . ' ' . $profilUser['nom']); ?></h1>
                <div class="role"><?php echo e(($profilUser['specialite'] ?: 'Membre') . ' - ' . ($profilUser['promo'] ?: 'Sans promotion')); ?></div>
                <div class="bio"><?php echo e($profilUser['bio'] ?: 'Aucune bio pour le moment.'); ?></div>
            </div>
            <?php if ($isOwnerProfile): ?>
                <div class="profile-actions">
                    <a href="edit-profil.php" class="btn btn-secondary btn-sm">Modifier le profil</a>
                    <a href="logout.php" class="btn btn-danger btn-sm">Deconnexion</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="section-title">Publications</div>

        <?php if ($isOwnerProfile): ?>
            <div class="form-card form-card-post">
                <form action="post.php" method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="profil_id" value="<?php echo (int) $profilId; ?>">
                    <div class="form-group">
                        <textarea name="contenu" placeholder="Partagez quelque chose avec la promo..." rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-inline">Publier</button>
                </form>
            </div>
        <?php endif; ?>

        <div class="post-list">
            <?php foreach ($posts as $post): ?>
                <?php $isOwnerPost = $isLoggedIn && (int) $_SESSION['user_id'] === (int) $post['utilisateur_id']; ?>
                <div class="post-card">
                    <div class="post-meta">
                        <?php echo e($post['prenom'] . ' ' . $post['nom']); ?>
                        <?php if ($isOwnerPost): ?><span class="badge-owner">Vous</span><?php endif; ?>
                        - <?php echo e($post['created_at']); ?>
                    </div>
                    <div class="post-content"><?php echo nl2br(e($post['contenu'])); ?></div>

                    <?php if ($isOwnerPost): ?>
                        <div class="post-actions">
                            <a href="edit-post.php?id=<?php echo (int) $post['id']; ?>" class="btn btn-secondary btn-sm">Modifier</a>
                            <a href="delete-post.php?id=<?php echo (int) $post['id']; ?>" class="btn btn-danger btn-sm" data-confirm="Supprimer cette publication ?">Supprimer</a>
                        </div>
                    <?php endif; ?>

                    <div class="comment-list">
                        <?php foreach ($commentsByPost[(int) $post['id']] ?? [] as $comment): ?>
                            <div class="comment">
                                <div class="comment-author">
                                    <a href="profil.php?id=<?php echo (int) $comment['auteur_id']; ?>"><?php echo e($comment['prenom'] . ' ' . $comment['nom']); ?></a>
                                </div>
                                <div class="comment-text"><?php echo nl2br(e($comment['contenu'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($isLoggedIn): ?>
                        <form action="comment.php" method="POST" class="comment-form">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="post_id" value="<?php echo (int) $post['id']; ?>">
                            <input type="text" name="contenu" placeholder="Ajouter un commentaire..." required>
                            <button type="submit">Envoyer</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if (count($posts) === 0): ?>
                <div class="flash flash-success">Aucune publication pour le moment.</div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>Trombinoscope &mdash; Projet PHP &copy; <span class="footer-year"></span></p>
        </div>
    </footer>

</body>

</html>