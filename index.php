<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
if (z10_is_logged_in()) {
    header('Location: panel.php');
    exit;
}
$errors = [
    'login' => 'Nieprawidłowy login lub hasło.',
    'csrf' => 'Sesja formularza wygasła. Odśwież stronę.',
];
$error = $_GET['error'] ?? '';
$errorMessage = is_string($error) && isset($errors[$error]) ? $errors[$error] : '';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Datacenter — logowanie</title>
    <link rel="stylesheet" href="bootstrap.min.css">
    <link rel="stylesheet" href="twoj_css.css">
</head>
<body class="auth-page">
<main class="container d-flex justify-content-center align-items-center min-vh-100 py-5">
    <section class="card auth-card border-0 shadow-lg">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="login-mark mb-3" aria-hidden="true">DC</div>
                <h1 class="h3 fw-bold text-primary">Datacenter</h1>
                <p class="text-secondary mb-0">Zaloguj się, aby zobaczyć firmę od środka.</p>
            </div>
            <?php if (isset($_GET['registered'])): ?><div class="alert alert-success">Konto zostało utworzone. Możesz się zalogować.</div><?php endif; ?>
            <?php if ($errorMessage !== ''): ?><div class="alert alert-danger" role="alert"><?= z10_escape($errorMessage) ?></div><?php endif; ?>
            <form method="post" action="weryfikuj.php">
                <input type="hidden" name="csrf_token" value="<?= z10_escape(z10_csrf_token()) ?>">
                <label class="form-label fw-semibold" for="nazwisko">Login</label>
                <input class="form-control form-control-lg mb-3" id="nazwisko" name="nazwisko" required autocomplete="username" autofocus>
                <label class="form-label fw-semibold" for="haslo">Hasło</label>
                <input class="form-control form-control-lg mb-4" type="password" id="haslo" name="haslo" required autocomplete="current-password">
                <button class="btn btn-primary btn-lg w-100" type="submit">Zaloguj się</button>
            </form>
            <a class="btn btn-outline-primary w-100 mt-3" href="rejestracja.php">Załóż konto pracownika</a>
        </div>
    </section>
</main>
</body>
</html>
