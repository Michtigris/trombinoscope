<?php
require_once 'config.php';

$flash = flash_get('flash');
$flashError = flash_get('flash_error');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        flash_set('flash_error', 'Jeton de securite invalide. Merci de reessayer.');
        header('Location: register.php');
        exit();
    }

    $prenom = trim($_POST['prenom'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $promo = trim($_POST['promo'] ?? '');
    $specialite = trim($_POST['specialite'] ?? '');
    $bio = trim($_POST['bio'] ?? '');

    if ($prenom === '' || $nom === '' || $email === '' || $password === '' || $promo === '') {
        flash_set('flash_error', 'Veuillez remplir tous les champs obligatoires.');
        header('Location: register.php');
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('flash_error', 'Adresse email invalide.');
        header('Location: register.php');
        exit();
    }

    if (strlen($password) < 8) {
        flash_set('flash_error', 'Le mot de passe doit contenir au moins 8 caracteres.');
        header('Location: register.php');
        exit();
    }

    $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        flash_set('flash_error', "L'adresse email est deja utilisee.");
        header('Location: register.php');
        exit();
    }

    $avatar = 'seed:' . bin2hex(random_bytes(8));
    $maxFileSize = 2097152;
    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];

    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $tmpPath = $_FILES['avatar']['tmp_name'];
        $originalName = $_FILES['avatar']['name'];
        $fileSize = (int) $_FILES['avatar']['size'];
        $mimeType = '';

        if (function_exists('mime_content_type')) {
            $mimeType = (string) mime_content_type($tmpPath);
        }

        if (!in_array($mimeType, $allowedMimeTypes, true) || $fileSize > $maxFileSize) {
            flash_set('flash_error', 'Avatar invalide (format ou taille).');
            header('Location: register.php');
            exit();
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $uploadsDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
        if (!is_dir($uploadsDir)) {
            mkdir($uploadsDir, 0755, true);
        }

        $filename = uniqid('avatar_', true) . ($extension !== '' ? '.' . $extension : '');
        $destination = $uploadsDir . DIRECTORY_SEPARATOR . $filename;
        if (move_uploaded_file($tmpPath, $destination)) {
            $avatar = $filename;
        }
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO utilisateurs (prenom, nom, email, password, promo, specialite, bio, avatar) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$prenom, $nom, $email, $passwordHash, $promo, $specialite ?: null, $bio ?: null, $avatar]);

    $newUserId = (int) $pdo->lastInsertId();
    $_SESSION['user_id'] = $newUserId;
    $_SESSION['user_prenom'] = $prenom;

    flash_set('flash', 'Inscription reussie. Bienvenue !');
    header('Location: profil.php?id=' . $newUserId);
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trombinoscope - Inscription</title>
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
            <li><a href="login.php" class="btn-nav">Connexion</a></li>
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
            <div class="form-title">Creer un compte</div>
            <div class="form-subtitle">Rejoignez le trombinoscope de votre promotion.</div>

            <form action="" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>

                <div class="avatar-upload">
                    <img src="https://api.dicebear.com/7.x/personas/svg?seed=default&backgroundColor=e2ddd6" alt="Avatar par defaut" id="preview-avatar">
                    <div>
                        <label for="avatar">Photo de profil</label>
                        <input type="file" id="avatar" name="avatar" accept="image/*">
                        <p class="form-hint">JPG, PNG, WEBP ou AVIF, 2 Mo maximum.</p>
                    </div>
                </div>

                <hr class="divider">

                <div class="form-group">
                    <label for="prenom">Prenom</label>
                    <input type="text" id="prenom" name="prenom" placeholder="Alice" required>
                </div>

                <div class="form-group">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" placeholder="Martin" required>
                </div>

                <div class="form-group">
                    <label for="email">Adresse email</label>
                    <input type="email" id="email" name="email" placeholder="alice@exemple.fr" required>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" placeholder="8 caracteres minimum" required>
                    <p class="form-hint">Au moins 8 caracteres.</p>
                </div>

                <div class="form-group">
                    <label for="promo">Promotion</label>
                    <select id="promo" name="promo" required>
                        <option value="">Choisissez votre promotion</option>
                        <option value="BUT1 2024">BUT1 2024</option>
                        <option value="BUT2 2023">BUT2 2023</option>
                        <option value="BUT3 2022">BUT3 2022</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="specialite">Specialite</label>
                    <input type="text" id="specialite" name="specialite" placeholder="Developpeur Web, Designer...">
                </div>

                <div class="form-group">
                    <label for="bio">Courte bio</label>
                    <textarea id="bio" name="bio" placeholder="Parlez-vous en quelques mots..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Creer mon compte</button>

            </form>

            <div class="form-footer">
                Deja inscrit ? <a href="login.php">Se connecter</a>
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