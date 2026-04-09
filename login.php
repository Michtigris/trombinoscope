<?php
require_once 'config.php';

$flash = flash_get('flash');
$flashError = flash_get('flash_error');
$rememberEmail = $_COOKIE['remember_email'] ?? '';
$emailValue = $rememberEmail;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        flash_set('flash_error', 'Jeton de securite invalide. Merci de reessayer.');
        header('Location: login.php');
        exit();
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    $emailValue = $email;

    if ($email === '' || $password === '') {
        $flashError = 'Email ou mot de passe incorrect.';
    } else {
        $stmt = $pdo->prepare('SELECT id, prenom, password FROM utilisateurs WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $flashError = 'Email ou mot de passe incorrect.';
        } else {
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_prenom'] = $user['prenom'];

            if ($remember) {
                setcookie('remember_email', $email, time() + (30 * 24 * 60 * 60), '/');
            } else {
                setcookie('remember_email', '', time() - 3600, '/');
            }

            header('Location: index.php');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trombinoscope - Connexion</title>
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
            <li><a href="register.php" class="btn-nav">Inscription</a></li>
        </ul>
    </nav>

    <div class="container-sm">

        <?php if ($flash !== ''): ?>
            <div class="flash flash-success"><?php echo e($flash); ?></div>
        <?php endif; ?>

        <?php if ($flashError !== ''): ?>
            <div class="flash flash-error"><?php echo e($flashError); ?></div>
        <?php endif; ?>

        <div class="form-card">
            <div class="form-title">Se connecter</div>
            <div class="form-subtitle">Bon retour parmi nous.</div>

            <form action="" method="POST">
                <?php echo csrf_field(); ?>

                <div class="form-group">
                    <label for="email">Adresse email</label>
                    <input type="email" id="email" name="email" placeholder="alice@exemple.fr" value="<?php echo e($emailValue); ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" placeholder="Votre mot de passe" required>
                </div>

                <div class="form-check">
                    <input type="checkbox" id="remember" name="remember" value="1" <?php echo $rememberEmail !== '' ? 'checked' : ''; ?>>
                    <label for="remember">Se souvenir de moi</label>
                </div>

                <button type="submit" class="btn btn-primary">Se connecter</button>

            </form>

            <div class="form-footer">
                Pas encore de compte ? <a href="register.php">S'inscrire</a>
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