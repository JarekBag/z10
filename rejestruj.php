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
    header('Location: rejestracja.php?error=csrf');
    exit;
}

$username = $_POST['nazwisko'] ?? '';
$password = $_POST['haslo'] ?? '';
$passwordConfirmation = $_POST['haslo_powtorz'] ?? '';
$floorId = filter_var($_POST['idpod'] ?? null, FILTER_VALIDATE_INT);
$x = filter_var($_POST['X_pracownika'] ?? '20', FILTER_VALIDATE_FLOAT);
$y = filter_var($_POST['Y_pracownika'] ?? '25', FILTER_VALIDATE_FLOAT);
if (!is_string($username) || trim($username) === '' || !is_string($password) || $password === ''
    || !is_string($passwordConfirmation) || $passwordConfirmation === '') {
    header('Location: rejestracja.php?error=empty');
    exit;
}
if (!hash_equals($password, $passwordConfirmation)) {
    header('Location: rejestracja.php?error=password');
    exit;
}
if ($floorId === false || $x === false || $y === false || $x < 0 || $x > 100 || $y < 0 || $y > 100) {
    header('Location: rejestracja.php?error=floor');
    exit;
}

$username = trim($username);
$avatar = '';
try {
    $floorCheck = $pdo->prepare('SELECT COUNT(*) FROM podklad WHERE idpod = ?');
    $floorCheck->execute([$floorId]);
    if ((int)$floorCheck->fetchColumn() === 0) {
        header('Location: rejestracja.php?error=floor');
        exit;
    }

    if (isset($_FILES['avatar'])) {
        $upload = $_FILES['avatar'];
        if (!is_array($upload)) {
            header('Location: rejestracja.php?error=upload_failed');
            exit;
        }

        $uploadError = filter_var($upload['error'] ?? null, FILTER_VALIDATE_INT);
        if ($uploadError === false) {
            header('Location: rejestracja.php?error=upload_failed');
            exit;
        }
        if ($uploadError !== UPLOAD_ERR_NO_FILE) {
            if ($uploadError !== UPLOAD_ERR_OK) {
                $uploadErrorMessages = [
                    UPLOAD_ERR_INI_SIZE => 'upload_size',
                    UPLOAD_ERR_FORM_SIZE => 'upload_size',
                    UPLOAD_ERR_PARTIAL => 'upload_partial',
                    UPLOAD_ERR_NO_TMP_DIR => 'upload_temp',
                    UPLOAD_ERR_CANT_WRITE => 'upload_write',
                    UPLOAD_ERR_EXTENSION => 'upload_blocked',
                ];
                $errorKey = $uploadErrorMessages[$uploadError] ?? 'upload_failed';
                header('Location: rejestracja.php?error=' . $errorKey);
                exit;
            }

            $temporaryPath = $_FILES['avatar']['tmp_name'] ?? '';
            $fileSize = (int)($upload['size'] ?? 0);
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if ($fileSize > 2 * 1024 * 1024) {
                header('Location: rejestracja.php?error=upload_size');
                exit;
            }
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
                || !is_string($temporaryPath)
                || !is_uploaded_file($temporaryPath)
                || $fileSize < 1) {
                header('Location: rejestracja.php?error=avatar');
                exit;
            }

            $mimeType = mime_content_type($_FILES['avatar']['tmp_name']);
            $imageInfo = getimagesize($temporaryPath);
            $imageData = file_get_contents($_FILES['avatar']['tmp_name']);
            if (!is_string($mimeType) || !in_array($mimeType, $allowedTypes, true)
                || $imageInfo === false || !is_string($imageData)) {
                header('Location: rejestracja.php?error=avatar');
                exit;
            }

            $avatar = 'data:' . $mimeType . ';base64,' . base64_encode($imageData);
        }
    }

    $columnTypeQuery = $pdo->prepare(
        "SELECT DATA_TYPE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'pracownik'
           AND COLUMN_NAME = 'nazwa_pliku_fotki_pracownika'"
    );
    $columnTypeQuery->execute();
    $columnType = strtolower((string)$columnTypeQuery->fetchColumn());
    if ($columnType !== 'longtext') {
        $pdo->exec(
            'ALTER TABLE pracownik
             MODIFY nazwa_pliku_fotki_pracownika LONGTEXT NULL'
        );
    }

    $insert = $pdo->prepare(
        'INSERT INTO pracownik (idpod, nazwisko, haslo, stan, X_pracownika, Y_pracownika, nazwa_pliku_fotki_pracownika)
         VALUES (?, ?, ?, 1, ?, ?, ?)'
    );
    $insert->bindValue(1, $floorId, PDO::PARAM_INT);
    $insert->bindValue(2, $username, PDO::PARAM_STR);
    $insert->bindValue(3, password_hash($password, PASSWORD_DEFAULT), PDO::PARAM_STR);
    $insert->bindValue(4, (string)$x, PDO::PARAM_STR);
    $insert->bindValue(5, (string)$y, PDO::PARAM_STR);
    $insert->bindValue(6, $avatar, PDO::PARAM_STR);
    $insert->execute();
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        header('Location: rejestracja.php?error=duplicate');
        exit;
    }
    error_log('Z10 registration error: ' . $exception->getMessage());
    header('Location: rejestracja.php?error=database');
    exit;
}

header('Location: index.php?registered=1');
exit;
