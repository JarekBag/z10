<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Ta strona obsługuje wyłącznie żądania POST.');
}
if (!z10_valid_csrf_token($_POST['csrf_token'] ?? null)) {
    header('Location: index.php?error=csrf');
    exit;
}

$username = $_POST['nazwisko'] ?? '';
$password = $_POST['haslo'] ?? '';
if (!is_string($username) || !is_string($password) || trim($username) === '' || $password === '') {
    header('Location: index.php?error=login');
    exit;
}
$username = trim($username);

$statement = $pdo->prepare(
    'SELECT idp, nazwisko, haslo, stan, idpod, nazwa_pliku_fotki_pracownika
     FROM pracownik WHERE nazwisko = ? LIMIT 1'
);
$statement->execute([$username]);
$employee = $statement->fetch();
$passwordMatches = is_array($employee)
    && is_string($employee['haslo'])
    && (password_verify($password, $employee['haslo']) || hash_equals($employee['haslo'], $password));

if (!$passwordMatches) {
    header('Location: index.php?error=login');
    exit;
}

session_regenerate_id(true);
$_SESSION['loggedin'] = true;
$_SESSION['idp'] = (int)$employee['idp'];
$_SESSION['username'] = (string)$employee['nazwisko'];
$_SESSION['nazwisko'] = (string)$employee['nazwisko'];
$avatar = $employee['nazwa_pliku_fotki_pracownika'] ?? '';
$_SESSION['fotka'] = is_string($avatar) && $avatar !== '' ? $avatar : null;
$_SESSION['avatar'] = $_SESSION['fotka'];
$_SESSION['temp_avatar_data'] = is_string($avatar) ? $avatar : '';
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
header('Location: panel.php');
exit;
