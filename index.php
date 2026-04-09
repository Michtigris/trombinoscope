<?php
require_once 'config.php';

$flash = flash_get('flash');
$flashError = flash_get('flash_error');
$promoFilter = trim($_GET['promo'] ?? '');

if ($promoFilter !== '') {
    $stmt = $pdo->prepare('SELECT id, prenom, nom, specialite, promo, avatar FROM utilisateurs WHERE promo = ? ORDER BY nom, prenom');
    $stmt->execute([$promoFilter]);
} else {
    $stmt = $pdo->query('SELECT id, prenom, nom, specialite, promo, avatar FROM utilisateurs ORDER BY nom, prenom');
}
$users = $stmt->fetchAll();

$promosStmt = $pdo->query('SELECT DISTINCT promo FROM utilisateurs WHERE promo IS NOT NULL AND promo <> "" ORDER BY promo');
$promos = $promosStmt->fetchAll(PDO::FETCH_COLUMN);

$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trombinoscope - Accueil</title>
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
                <li><a href="logout.php" class="btn-nav">Deconnexion</a></li>
            <?php else: ?>
                <li><a href="register.php">Inscription</a></li>
                <li><a href="login.php" class="btn-nav">Connexion</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="container">

        <div class="hero">
            <h1>Le trombinoscope<br>de <em>votre promo <u>BUT</u></em></h1>
            <p>Retrouvez vos camarades, partagez des publications et commentez leurs posts.</p>
            <?php if (!$isLoggedIn): ?>
                <a href="register.php" class="btn btn-primary btn-inline">Rejoindre la promo</a>
            <?php endif; ?>
        </div>

        <?php if ($flash !== ''): ?>
            <div class="flash flash-success"><?php echo e($flash); ?></div>
        <?php endif; ?>

        <?php if ($flashError !== ''): ?>
            <div class="flash flash-error"><?php echo e($flashError); ?></div>
        <?php endif; ?>

        <div class="filter-bar">
            <a href="index.php" class="filter-btn <?php echo $promoFilter === '' ? 'active' : ''; ?>">Tous</a>
            <?php foreach ($promos as $promo): ?>
                <a href="index.php?promo=<?php echo urlencode($promo); ?>" class="filter-btn <?php echo $promoFilter === $promo ? 'active' : ''; ?>"><?php echo e($promo); ?></a>
            <?php endforeach; ?>
        </div>

        <div class="trombi-grid">
            <?php foreach ($users as $user): ?>
                <div class="trombi-card card">
                    <a href="profil.php?id=<?php echo (int) $user['id']; ?>">
                        <img class="card-img" src="<?php echo e(avatar_src($user['avatar'] ?? '', 'user-' . (int) $user['id'])); ?>" alt="<?php echo e($user['prenom'] . ' ' . $user['nom']); ?>">
                        <div class="card-body">
                            <div class="card-name"><?php echo e($user['prenom'] . ' ' . $user['nom']); ?></div>
                            <div class="card-role"><?php echo e($user['specialite'] ?: 'Membre'); ?></div>
                            <span class="card-promo"><?php echo e($user['promo'] ?: 'Sans promotion'); ?></span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>

            <?php if (count($users) === 0): ?>
                <div class="flash flash-error">Aucun membre trouve pour ce filtre.</div>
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