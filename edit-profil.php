<?php
require_once 'auth.php';

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT id, prenom, nom, email, specialite, promo, bio, avatar FROM utilisateurs WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    flash_set('flash_error', 'Utilisateur introuvable.');
    header('Location: index.php');
    exit();
}

$flashError = flash_get('flash_error');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        flash_set('flash_error', 'Jeton de securite invalide.');
        header('Location: edit-profil.php');
        exit();
    }

    $postedId = (int) ($_POST['user_id'] ?? 0);
    if ($postedId !== $userId) {
        flash_set('flash_error', 'Action non autorisee.');
        header('Location: index.php');
        exit();
    }

    $prenom = trim($_POST['prenom'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $specialite = trim($_POST['specialite'] ?? '');
    $promo = trim($_POST['promo'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($prenom === '' || $nom === '' || $email === '' || $promo === '') {
        flash_set('flash_error', 'Veuillez remplir les champs obligatoires.');
        header('Location: edit-profil.php');
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('flash_error', 'Adresse email invalide.');
        header('Location: edit-profil.php');
        exit();
    }

    $emailStmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = ? AND id <> ?');
    $emailStmt->execute([$email, $userId]);
    if ($emailStmt->fetch()) {
        flash_set('flash_error', 'Cette adresse email est deja utilisee.');
        header('Location: edit-profil.php');
        exit();
    }

    $avatar = $user['avatar'] ?: 'default.svg';
    $maxFileSize = 2097152;
    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];

    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $tmpPath = $_FILES['avatar']['tmp_name'];
        $originalName = $_FILES['avatar']['name'];
        $fileSize = (int) $_FILES['avatar']['size'];
        $mimeType = function_exists('mime_content_type') ? (string) mime_content_type($tmpPath) : '';

        if (!in_array($mimeType, $allowedMimeTypes, true) || $fileSize > $maxFileSize) {
            flash_set('flash_error', 'Avatar invalide (format ou taille).');
            header('Location: edit-profil.php');
            exit();
        }

        $uploadsDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
        if (!is_dir($uploadsDir)) {
            mkdir($uploadsDir, 0755, true);
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $filename = uniqid('avatar_', true) . ($extension !== '' ? '.' . $extension : '');
        $destination = $uploadsDir . DIRECTORY_SEPARATOR . $filename;

        if (move_uploaded_file($tmpPath, $destination)) {
            $avatar = $filename;
        }
    }

    $fields = [
        'prenom = ?',
        'nom = ?',
        'email = ?',
        'specialite = ?',
        'promo = ?',
        'bio = ?',
        'avatar = ?',
    ];
    $params = [$prenom, $nom, $email, $specialite ?: null, $promo, $bio ?: null, $avatar];

    if ($password !== '') {
        if (strlen($password) < 8) {
            flash_set('flash_error', 'Le mot de passe doit contenir au moins 8 caracteres.');
            header('Location: edit-profil.php');
            exit();
        }
        $fields[] = 'password = ?';
        $params[] = password_hash($password, PASSWORD_DEFAULT);
    }

    $params[] = $userId;
    $sql = 'UPDATE utilisateurs SET ' . implode(', ', $fields) . ' WHERE id = ?';
    $updateStmt = $pdo->prepare($sql);
    $updateStmt->execute($params);

    $_SESSION['user_prenom'] = $prenom;
    flash_set('flash', 'Profil mis a jour avec succes.');
    header('Location: profil.php?id=' . $userId);
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trombinoscope - Modifier mon profil</title>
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
            <li><a href="profil.php?id=<?php echo (int) $userId; ?>">Mon profil</a></li>
            <li><a href="logout.php">Deconnexion</a></li>
        </ul>
    </nav>

    <div class="container-sm">
        <?php if ($flashError !== ''): ?>
            <div class="flash flash-error"><?php echo e($flashError); ?></div>
        <?php endif; ?>

        <div class="form-card">
            <div class="form-title">Modifier mon profil</div>
            <div class="form-subtitle">Ces informations sont visibles par les membres.</div>

            <form action="" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="user_id" value="<?php echo (int) $userId; ?>">

                <div class="avatar-upload">
                    <img src="<?php echo e(avatar_src($user['avatar'] ?? '', 'user-' . (int) $user['id'])); ?>" alt="Avatar actuel" id="preview-avatar">
                    <div>
                        <label for="avatar">Changer la photo</label>
                        <input type="file" id="avatar" name="avatar" accept="image/*">
                        <p class="form-hint">Laissez vide pour conserver la photo actuelle.</p>
                    </div>
                </div>

                <hr class="divider">

                <div class="form-group">
                    <label for="prenom">Prenom</label>
                    <input type="text" id="prenom" name="prenom" value="<?php echo e($user['prenom']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" value="<?php echo e($user['nom']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="specialite">Specialite</label>
                    <input type="text" id="specialite" name="specialite" value="<?php echo e($user['specialite']); ?>">
                </div>

                <div class="form-group">
                    <label for="promo">Promotion</label>
                    <select id="promo" name="promo" required>
                        <option value="BUT1 2024" <?php echo $user['promo'] === 'BUT1 2024' ? 'selected' : ''; ?>>BUT1 2024</option>
                        <option value="BUT2 2023" <?php echo $user['promo'] === 'BUT2 2023' ? 'selected' : ''; ?>>BUT2 2023</option>
                        <option value="BUT3 2022" <?php echo $user['promo'] === 'BUT3 2022' ? 'selected' : ''; ?>>BUT3 2022</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio"><?php echo e($user['bio']); ?></textarea>
                </div>

                <hr class="divider">

                <div class="form-group">
                    <label for="email">Adresse email</label>
                    <input type="email" id="email" name="email" value="<?php echo e($user['email']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">Nouveau mot de passe</label>
                    <input type="password" id="password" name="password" placeholder="Laissez vide pour ne pas changer">
                    <p class="form-hint">Minimum 8 caracteres si vous le modifiez.</p>
                </div>

                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </form>

            <div class="form-footer">
                <a href="profil.php?id=<?php echo (int) $userId; ?>">Annuler et retourner au profil</a>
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