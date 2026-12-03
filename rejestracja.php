<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
if (z10_is_logged_in()) {
    header('Location: panel.php');
    exit;
}
require_once __DIR__ . '/db.php';
$floors = $pdo->query('SELECT idpod, nazwa FROM podklad ORDER BY nazwa')->fetchAll();
$errors = [
    'csrf' => 'Sesja formularza wygasła. Spróbuj ponownie.',
    'empty' => 'Podaj login i hasło.',
    'password' => 'Podane hasła nie są identyczne.',
    'duplicate' => 'Taki login już istnieje.',
    'avatar' => 'Zdjęcie musi być prawidłowym obrazem JPG, PNG, GIF lub WebP.',
    'upload_size' => 'Zdjęcie przekracza limit rozmiaru serwera lub limit 2 MB.',
    'upload_partial' => 'Zdjęcie przesłało się tylko częściowo. Spróbuj ponownie.',
    'upload_temp' => 'Serwer nie ma dostępnego katalogu tymczasowego dla uploadu.',
    'upload_write' => 'Serwer nie mógł zapisać przesłanego zdjęcia.',
    'upload_blocked' => 'Serwer zablokował przesyłanie tego pliku.',
    'upload_failed' => 'Wystąpił błąd podczas przesyłania zdjęcia.',
    'floor' => 'Wybierz prawidłowy podkład.',
    'database' => 'Nie udało się utworzyć konta. Sprawdź połączenie z bazą danych.',
];
$error = $_GET['error'] ?? '';
$errorMessage = is_string($error) && isset($errors[$error]) ? $errors[$error] : '';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rejestracja pracownika — Datacenter</title>
    <link rel="stylesheet" href="bootstrap.min.css">
    <link rel="stylesheet" href="twoj_css.css">
</head>
<body class="auth-page">
<main class="container py-5">
    <section class="card registration-card shadow mx-auto">
        <div class="card-body p-4 p-md-5">
            <a href="index.php" class="text-decoration-none">&larr; Powrót do logowania</a>
            <h1 class="h3 text-center text-primary fw-bold mt-3 mb-4">Rejestracja pracownika</h1>
            <?php if ($errorMessage !== ''): ?><div class="alert alert-danger"><?= z10_escape($errorMessage) ?></div><?php endif; ?>
            <?php if (!$floors): ?>
                <div class="alert alert-warning">Administrator musi najpierw dodać podkład budynku.</div>
            <?php else: ?>
                <form method="post" action="rejestruj.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= z10_escape(z10_csrf_token()) ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="nazwisko">Login</label>
                            <input class="form-control" id="nazwisko" name="nazwisko" required autocomplete="username">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="haslo">Hasło</label>
                            <input class="form-control" type="password" id="haslo" name="haslo" required autocomplete="new-password">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="haslo_powtorz">Powtórz hasło</label>
                            <input class="form-control" type="password" id="haslo_powtorz" name="haslo_powtorz" required autocomplete="new-password">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="X_pracownika">Pozycja X (%)</label>
                            <input class="form-control" type="number" step="0.1" min="0" max="100" name="X_pracownika" id="X_pracownika" value="20" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="Y_pracownika">Pozycja Y (%)</label>
                            <input class="form-control" type="number" step="0.1" min="0" max="100" name="Y_pracownika" id="Y_pracownika" value="25" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="idpod">Podkład</label>
                            <select class="form-select" id="idpod" name="idpod" required>
                                <?php foreach ($floors as $floor): ?>
                                    <option value="<?= (int)$floor['idpod'] ?>"><?= z10_escape((string)$floor['nazwa']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="avatar">Zdjęcie pracownika</label>
                            <div class="text-center my-3">
                                <img id="avatarPreview" alt="Podgląd zdjęcia" style="max-width: 120px; max-height: 120px; width: auto; height: auto; object-fit: cover; border-radius: 8px; margin-top: 8px; display: none;">
                            </div>
                            <input class="form-control" type="file" id="avatar" name="avatar" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif">
                            <div class="form-text">Zdjęcie jest opcjonalne. Bez niego w pasku nawigacji pojawi się inicjał loginu.</div>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-lg w-100 mt-4" type="submit">Zarejestruj</button>
                </form>
                <p class="text-center mt-3 mb-0"><a href="index.php">Powrót do logowania</a></p>
            <?php endif; ?>
        </div>
    </section>
</main>
<script>
    const avatarInput = document.getElementById('avatar');
    if (avatarInput) avatarInput.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (file) {
            const preview = document.getElementById('avatarPreview');
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'inline-block';
        }
    });
</script>
</body>
</html>
