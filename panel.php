<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/auth.php';
z10_require_viewer();
require_once __DIR__ . '/db.php';

$isAdmin = z10_is_admin();
$sekcja = $_GET['sekcja'] ?? 'mapa';
$allowedSections = ['mapa', 'tabela', 'statusy', 'dodaj', 'admin'];
if (!is_string($sekcja) || !in_array($sekcja, $allowedSections, true)
    || ($sekcja === 'admin' && !$isAdmin)) {
    $sekcja = 'mapa';
}
$highlightIdp = $sekcja === 'mapa' && isset($_GET['highlight_idp'])
    ? max(0, (int)$_GET['highlight_idp'])
    : 0;
$currentSection = $sekcja;
$states = [
    0 => 'brak',
    1 => 'praca lokalna',
    2 => 'praca zdalna online',
    4 => 'dyżur pod telefonem',
    5 => 'praca lokalna u klienta',
    6 => 'po pracy',
    7 => 'urlop',
    8 => 'L4',
];
$stateIcons = [
    2 => 'rj45.svg',
    4 => 'telefon.svg',
    5 => 'klient.svg',
    6 => 'ksiezyc.svg',
    7 => 'slonce.svg',
    8 => 'lozko.svg',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    z10_require_employee();
    if (!z10_valid_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Sesja formularza wygasła. Odśwież stronę.');
    }

    $action = $_POST['action'] ?? '';
    $redirectSection = 'mapa';
    try {
        if ($action === 'save_positions') {
            $positionsJson = $_POST['positions'] ?? '';
            $positions = is_string($positionsJson) ? json_decode($positionsJson, true) : null;
            $floorId = filter_var($_POST['view_floor'] ?? null, FILTER_VALIDATE_INT);
            if (!is_array($positions) || $floorId === false || $floorId < 1) {
                throw new RuntimeException('Pozycje lub podkład są nieprawidłowe.');
            }
            foreach ($positions as $position) {
                if (!is_array($position) || !isset($position['kind'], $position['id'], $position['x'], $position['y'])
                    || !in_array($position['kind'], ['asset', 'employee'], true)
                    || !is_numeric($position['id']) || (int)$position['id'] < 1
                    || !is_numeric($position['x']) || !is_numeric($position['y'])
                    || (float)$position['x'] < 0 || (float)$position['x'] > 100
                    || (float)$position['y'] < 0 || (float)$position['y'] > 100) {
                    throw new RuntimeException('Współrzędne muszą mieścić się w zakresie 0–100%.');
                }
            }
            $pdo->beginTransaction();
            $assetUpdate = $pdo->prepare('UPDATE srodek SET X_srodka = ?, Y_srodka = ? WHERE ids = ? AND idpod = ?');
            $employeeUpdate = $pdo->prepare('UPDATE pracownik SET X_pracownika = ?, Y_pracownika = ? WHERE idp = ? AND idpod = ?');
            foreach ($positions as $position) {
                $coordinates = [(float)$position['x'], (float)$position['y'], (int)$position['id'], $floorId];
                if ($position['kind'] === 'employee') {
                    $employeeUpdate->execute($coordinates);
                } else {
                    $assetUpdate->execute($coordinates);
                }
            }
            $pdo->commit();
            $_SESSION['notice'] = 'Zapisano pozycje na mapie.';
        } elseif ($action === 'add_asset' || $action === 'edit_asset') {
            $nameId = filter_var($_POST['idnazwa'] ?? null, FILTER_VALIDATE_INT);
            $typeId = filter_var($_POST['idtyp'] ?? null, FILTER_VALIDATE_INT);
            $floorId = filter_var($_POST['idpod'] ?? null, FILTER_VALIDATE_INT);
            $roomId = filter_var($_POST['idpom'] ?? null, FILTER_VALIDATE_INT);
            $cost = filter_var($_POST['koszt'] ?? null, FILTER_VALIDATE_FLOAT);
            $x = filter_var($_POST['X_srodka'] ?? null, FILTER_VALIDATE_FLOAT);
            $y = filter_var($_POST['Y_srodka'] ?? null, FILTER_VALIDATE_FLOAT);
            $assetName = trim((string)($_POST['nazwa'] ?? ''));
            $identifier = trim((string)($_POST['identyfikator'] ?? ''));
            $dateInput = trim((string)($_POST['datatime'] ?? ''));
            $date = DateTime::createFromFormat('!Y-m-d\TH:i', $dateInput);
            $dateErrors = DateTime::getLastErrors();
            if ($nameId === false || $typeId === false || $floorId === false || $roomId === false
                || $cost === false || $cost < 0 || $x === false || $x < 0 || $x > 100
                || $y === false || $y < 0 || $y > 100 || $assetName === '' || $identifier === '' || !$date
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
                throw new RuntimeException('Uzupełnij poprawnie wszystkie pola środka.');
            }
            $values = [
                $floorId, $roomId, $typeId, $nameId, $assetName, $identifier, $cost,
                $date->format('Y-m-d H:i:s'), $x, $y, trim((string)($_POST['uwagi'] ?? '')),
            ];
            if ($action === 'add_asset') {
                $insert = $pdo->prepare(
                    'INSERT INTO srodek (idp, idpod, idpom, idtyp, idnazwa, nazwa, identyfikator, koszt, datatime, X_srodka, Y_srodka, uwagi)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insert->execute(array_merge([(int)$_SESSION['idp']], $values));
                $_SESSION['notice'] = 'Dodano środek do ewidencji.';
                $redirectSection = 'tabela';
            } else {
                $assetId = filter_var($_POST['ids'] ?? null, FILTER_VALIDATE_INT);
                if ($assetId === false || $assetId < 1) {
                    throw new RuntimeException('Nieprawidłowy środek.');
                }
                $update = $pdo->prepare(
                    'UPDATE srodek
                     SET idpod = ?, idpom = ?, idtyp = ?, idnazwa = ?, nazwa = ?, identyfikator = ?, koszt = ?,
                         datatime = ?, X_srodka = ?, Y_srodka = ?, uwagi = ?
                     WHERE ids = ?'
                );
                $update->execute(array_merge($values, [$assetId]));
                $_SESSION['notice'] = 'Zapisano zmiany środka.';
                $redirectSection = 'tabela';
            }
        } elseif ($action === 'delete_asset') {
            $assetId = filter_var($_POST['ids'] ?? null, FILTER_VALIDATE_INT);
            if ($assetId === false || $assetId < 1) {
                throw new RuntimeException('Nieprawidłowy środek.');
            }
            $delete = $pdo->prepare('DELETE FROM srodek WHERE ids = ?');
            $delete->execute([$assetId]);
            $_SESSION['notice'] = 'Usunięto środek.';
            $redirectSection = 'tabela';
        } elseif ($action === 'change_state') {
            $employeeId = filter_var($_POST['employee_id'] ?? null, FILTER_VALIDATE_INT);
            $state = filter_var($_POST['stan'] ?? null, FILTER_VALIDATE_INT);
            if ($employeeId === false || $state === false || !array_key_exists($state, $states)) {
                throw new RuntimeException('Wybierz pracownika i prawidłowy stan.');
            }
            $update = $pdo->prepare('UPDATE pracownik SET stan = ? WHERE idp = ?');
            $update->execute([$state, $employeeId]);
            $_SESSION['notice'] = 'Zmieniono stan pracownika.';
            $redirectSection = 'statusy';
        } elseif ($action === 'save_own_coordinates') {
            $x = filter_var($_POST['X_pracownika'] ?? null, FILTER_VALIDATE_FLOAT);
            $y = filter_var($_POST['Y_pracownika'] ?? null, FILTER_VALIDATE_FLOAT);
            $employeeFloorId = filter_var($_POST['idpod'] ?? null, FILTER_VALIDATE_INT);
            if ($x === false || $y === false || $x < 0 || $x > 100 || $y < 0 || $y > 100) {
                throw new RuntimeException('Współrzędne muszą mieścić się w zakresie 0–100%.');
            }
            if ($employeeFloorId === false || $employeeFloorId < 1) {
                throw new RuntimeException('Wybierz prawidłowy podkład.');
            }
            $floorCheck = $pdo->prepare('SELECT COUNT(*) FROM podklad WHERE idpod = ?');
            $floorCheck->execute([$employeeFloorId]);
            if ((int)$floorCheck->fetchColumn() === 0) {
                throw new RuntimeException('Wybierz prawidłowy podkład.');
            }
            $update = $pdo->prepare('UPDATE pracownik SET X_pracownika = ?, Y_pracownika = ?, idpod = ? WHERE idp = ?');
            $update->execute([$x, $y, $employeeFloorId, (int)$_SESSION['idp']]);
            $_SESSION['notice'] = 'Zapisano Twoje współrzędne i podkład.';
            $redirectSection = 'statusy';
        } elseif ($action === 'add_floor' && $isAdmin) {
            $label = trim((string)($_POST['nazwa_podkladu'] ?? ''));
            $upload = $_FILES['podklad_file'] ?? null;
            if ($label === '' || !is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Podaj nazwę podkładu i wybierz plik graficzny.');
            }
            $tmp = (string)($upload['tmp_name'] ?? '');
            $extension = strtolower(pathinfo((string)($upload['name'] ?? ''), PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $imageInfo = is_uploaded_file($tmp) ? getimagesize($tmp) : false;
            if (!in_array($extension, $allowedExtensions, true) || (int)($upload['size'] ?? 0) > 15 * 1024 * 1024
                || $imageInfo === false) {
                throw new RuntimeException('Podkład musi być obrazem JPG, PNG, WebP lub GIF do 15 MB.');
            }
            $floorDirectory = __DIR__ . '/podklady';
            if (!is_dir($floorDirectory) && !mkdir($floorDirectory, 0755, true) && !is_dir($floorDirectory)) {
                throw new RuntimeException('Nie udało się przygotować katalogu podkładów.');
            }
            $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
            $filePath = $floorDirectory . '/' . $fileName;
            if (!move_uploaded_file($tmp, $filePath)) {
                throw new RuntimeException('Nie udało się zapisać pliku podkładu.');
            }
            try {
                $insert = $pdo->prepare('INSERT INTO podklad (nazwa, nazwa_pliku) VALUES (?, ?)');
                $insert->execute([$label, $fileName]);
            } catch (Throwable $exception) {
                if (is_file($filePath)) {
                    unlink($filePath);
                }
                throw $exception;
            }
            $_SESSION['notice'] = 'Dodano podkład budynku.';
            $redirectSection = 'admin';
        } elseif ($action === 'delete_floor' && $isAdmin) {
            $floorId = filter_var($_POST['idpod'] ?? null, FILTER_VALIDATE_INT);
            if ($floorId === false || $floorId < 1) {
                throw new RuntimeException('Nieprawidłowy podkład.');
            }
            $usageCheck = $pdo->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM srodek WHERE idpod = ?) +
                    (SELECT COUNT(*) FROM pracownik WHERE idpod = ?)'
            );
            $usageCheck->execute([$floorId, $floorId]);
            if ((int)$usageCheck->fetchColumn() > 0) {
                throw new RuntimeException('Nie można usunąć podkładu, do którego przypisano pracowników lub środki.');
            }
            $lookup = $pdo->prepare('SELECT nazwa_pliku FROM podklad WHERE idpod = ?');
            $lookup->execute([$floorId]);
            $floorFile = $lookup->fetchColumn();
            if ($floorFile === false) {
                throw new RuntimeException('Nie znaleziono podkładu.');
            }
            $delete = $pdo->prepare('DELETE FROM podklad WHERE idpod = ?');
            $delete->execute([$floorId]);
            $stillUsed = $pdo->prepare('SELECT COUNT(*) FROM podklad WHERE nazwa_pliku = ?');
            $stillUsed->execute([$floorFile]);
            if ((int)$stillUsed->fetchColumn() === 0 && preg_match('/\A[A-Za-z0-9._-]+\z/', (string)$floorFile)) {
                $path = __DIR__ . '/podklady/' . $floorFile;
                if (is_file($path)) {
                    unlink($path);
                }
            }
            $_SESSION['notice'] = 'Usunięto podkład.';
            $redirectSection = 'admin';
        } else {
            http_response_code(403);
            exit('Nie masz uprawnień do tej operacji.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Z10 panel action error: ' . $exception->getMessage());
        $_SESSION['error'] = $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'Operacja nie powiodła się. Sprawdź dane i spróbuj ponownie.';
        if ($action === 'add_asset' || $action === 'edit_asset' || $action === 'delete_asset') {
            $redirectSection = 'tabela';
        } elseif ($action === 'change_state' || $action === 'save_own_coordinates') {
            $redirectSection = 'statusy';
        } elseif ($action === 'add_floor' || $action === 'delete_floor') {
            $redirectSection = 'admin';
        }
    }

    $redirectFloor = filter_var($_POST['view_floor'] ?? null, FILTER_VALIDATE_INT);
    $redirectUrl = 'panel.php?sekcja=' . rawurlencode($redirectSection);
    if ($redirectFloor !== false && $redirectFloor > 0) {
        $redirectUrl .= '&podklad=' . $redirectFloor;
    }
    header('Location: ' . $redirectUrl);
    exit;
}

$floors = $pdo->query('SELECT idpod, nazwa, nazwa_pliku FROM podklad ORDER BY nazwa')->fetchAll();
$floorId = filter_var($_GET['idpod'] ?? $_GET['podklad'] ?? null, FILTER_VALIDATE_INT);
$activeFloor = null;
foreach ($floors as $floor) {
    if ($floorId !== false && $floorId !== null && (int)$floor['idpod'] === (int)$floorId) {
        $activeFloor = $floor;
        break;
    }
}
if ($activeFloor === null && $floors) {
    $activeFloor = $floors[0];
}

$assets = [];
$employees = [];
if ($activeFloor !== null) {
    $assetsQuery = $pdo->prepare(
        'SELECT s.*, tn.nazwa AS typ_nazwa, nn.nazwa AS rodzaj_nazwa, nn.nazwa_pliku AS ikona,
                p.nazwa AS pomieszczenie, pod.nazwa AS podklad_nazwa, prac.nazwisko AS osoba
         FROM srodek s
         LEFT JOIN typ_srodka tn ON tn.idtyp = s.idtyp
         LEFT JOIN nazwa_srodka nn ON nn.idnazwa = s.idnazwa
         LEFT JOIN pomieszczenie p ON p.idpom = s.idpom
         LEFT JOIN podklad pod ON pod.idpod = s.idpod
         LEFT JOIN pracownik prac ON prac.idp = s.idp
         WHERE s.idpod = ? ORDER BY s.identyfikator'
    );
    $assetsQuery->execute([(int)$activeFloor['idpod']]);
    $assets = $assetsQuery->fetchAll();
    $employeesQuery = $pdo->prepare(
        'SELECT idp, idpod, nazwisko, stan, X_pracownika, Y_pracownika, nazwa_pliku_fotki_pracownika
         FROM pracownik WHERE idpod = ? AND stan <> 0 ORDER BY nazwisko'
    );
    $employeesQuery->execute([(int)$activeFloor['idpod']]);
    $employees = $employeesQuery->fetchAll();
}

$allAssets = $pdo->query(
    'SELECT s.*, tn.nazwa AS typ_nazwa, p.nazwa AS pomieszczenie, pod.nazwa AS podklad_nazwa, prac.nazwisko AS osoba
     FROM srodek s
     LEFT JOIN typ_srodka tn ON tn.idtyp = s.idtyp
     LEFT JOIN pomieszczenie p ON p.idpom = s.idpom
     LEFT JOIN podklad pod ON pod.idpod = s.idpod
     LEFT JOIN pracownik prac ON prac.idp = s.idp
     ORDER BY s.identyfikator'
)->fetchAll();
$srodki = $allAssets;
$sumaKosztow = 0.0;
foreach ($srodki as $srodek) {
    $sumaKosztow += (float)$srodek['koszt'];
}
$assetNames = $pdo->query('SELECT idnazwa, nazwa, nazwa_pliku FROM nazwa_srodka ORDER BY nazwa')->fetchAll();
$types = $pdo->query('SELECT idtyp, nazwa FROM typ_srodka ORDER BY nazwa')->fetchAll();
$rooms = $pdo->query('SELECT idpom, nazwa FROM pomieszczenie ORDER BY nazwa')->fetchAll();
$staff = $pdo->query(
    'SELECT p.idp, p.idpod, p.nazwisko, p.stan, p.X_pracownika, p.Y_pracownika,
            p.nazwa_pliku_fotki_pracownika, pod.nazwa AS podklad_nazwa
     FROM pracownik p
     LEFT JOIN podklad pod ON pod.idpod = p.idpod
     ORDER BY p.nazwisko'
)->fetchAll();
$ownQuery = $pdo->prepare('SELECT idp, idpod, X_pracownika, Y_pracownika FROM pracownik WHERE idp = ? LIMIT 1');
$ownQuery->execute([(int)$_SESSION['idp']]);
$ownEmployee = $ownQuery->fetch() ?: null;
$notice = (string)($_SESSION['notice'] ?? '');
$errorMessage = (string)($_SESSION['error'] ?? '');
unset($_SESSION['notice'], $_SESSION['error']);

function z10_asset_icon(array $asset): string
{
    $filename = basename(str_replace('\\', '/', (string)($asset['ikona'] ?? '')));
    if (!preg_match('/\A[A-Za-z0-9._-]+\.(png|svg)\z/i', $filename) || !is_file(__DIR__ . '/ikony/' . $filename)) {
        return 'komputer.png';
    }
    return $filename;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Datacenter — wizualizacja</title>
    <link rel="stylesheet" href="bootstrap.min.css">
    <link rel="stylesheet" href="twoj_css.css">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.3/themes/base/jquery-ui.css">
    <style>
        .map-marker.employee-highlight {
            z-index: 50;
            border-radius: 50%;
            box-shadow: 0 0 0 4px #ffc107, 0 0 18px rgba(255, 193, 7, .95);
            transform: scale(1.2);
            animation: pulseHighlight .9s ease-in-out 6;
        }

        @keyframes pulseHighlight {
            50% {
                box-shadow: 0 0 0 7px rgba(13, 110, 253, .9), 0 0 28px rgba(255, 193, 7, 1);
                transform: scale(1.32);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .map-marker.employee-highlight {
                animation: none;
            }
        }
    </style>
</head>
<body id="top">
<?php include __DIR__ . '/header.php'; ?>
<main class="container-fluid px-lg-4 py-4">
    <?php if ($notice !== ''): ?><div class="alert alert-success" role="status"><?= z10_escape($notice) ?></div><?php endif; ?>
    <?php if ($errorMessage !== ''): ?><div class="alert alert-danger" role="alert"><?= z10_escape($errorMessage) ?></div><?php endif; ?>

    <?php if ($sekcja === 'mapa'): ?>
    <section class="card dashboard-section shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h2 class="h4 mb-1">Mapa obiektu</h2>
                    <p class="text-secondary mb-0">Przeciągnij znaczniki, a potem zapisz ich pozycje.</p>
                </div>
                <?php if ($floors): ?>
                    <form method="get" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="sekcja" value="mapa">
                        <label class="form-label mb-0" for="floorSelect">Podkład:</label>
                        <select class="form-select" id="floorSelect" name="podklad" onchange="this.form.submit()">
                            <?php foreach ($floors as $floor): ?>
                                <option value="<?= (int)$floor['idpod'] ?>" <?= (int)$floor['idpod'] === (int)$activeFloor['idpod'] ? 'selected' : '' ?>>
                                    <?= z10_escape((string)$floor['nazwa']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>
            </div>

            <?php if ($activeFloor === null): ?>
                <div class="alert alert-info mb-0">Brak podkładów budynku.</div>
            <?php else: ?>
                <?php
                $floorImage = basename(str_replace('\\', '/', (string)$activeFloor['nazwa_pliku']));
                if (!preg_match('/\A[A-Za-z0-9._-]+\z/', $floorImage) || !is_file(__DIR__ . '/podklady/' . $floorImage)) {
                    $floorImage = 'parter.png';
                }
                ?>
                <div class="floorplan" id="floorplan">
                    <img class="floorplan-image" src="podklady/<?= z10_escape($floorImage) ?>" alt="Podkład: <?= z10_escape((string)$activeFloor['nazwa']) ?>">
                    <?php foreach ($assets as $asset): ?>
                        <?php
                        $assetX = max(0, min(100, (float)$asset['X_srodka']));
                        $assetY = max(0, min(100, (float)$asset['Y_srodka']));
                        $tooltip = trim((string)$asset['nazwa'] . ' · ' . (string)($asset['pomieszczenie'] ?? '—') . ' · ' . number_format((float)$asset['koszt'], 2, ',', ' ') . ' zł · ' . (string)$asset['uwagi']);
                        ?>
                        <div class="map-marker asset-marker" data-kind="asset" data-id="<?= (int)$asset['ids'] ?>" data-x="<?= $assetX ?>" data-y="<?= $assetY ?>" style="left:<?= $assetX ?>%;top:<?= $assetY ?>%" data-bs-toggle="tooltip" data-bs-title="<?= z10_escape($tooltip) ?>">
                            <img src="ikony/<?= z10_escape(z10_asset_icon($asset)) ?>" alt="">
                            <span class="badge rounded-pill text-bg-dark"><?= z10_escape((string)$asset['identyfikator']) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <?php foreach ($employees as $employee): ?>
                        <?php
                        $employeeX = max(0, min(100, (float)$employee['X_pracownika']));
                        $employeeY = max(0, min(100, (float)$employee['Y_pracownika']));
                        $employeeState = (int)$employee['stan'];
                        $employeeTitle = (string)$employee['nazwisko'] . ' — ' . ($states[$employeeState] ?? 'brak');
                        $isHighlighted = (int)$employee['idp'] === $highlightIdp;
                        $employeeAvatarSrc = getAvatarUrl($employee['nazwa_pliku_fotki_pracownika'] ?? '');
                        ?>
                        <div class="map-marker employee-marker<?= $isHighlighted ? ' employee-highlight' : '' ?>" data-kind="employee" data-id="<?= (int)$employee['idp'] ?>" data-x="<?= $employeeX ?>" data-y="<?= $employeeY ?>" style="left:<?= $employeeX ?>%;top:<?= $employeeY ?>%" data-bs-toggle="tooltip" data-bs-title="<?= z10_escape($employeeTitle) ?>">
                            <?php if (isset($stateIcons[$employeeState])): ?>
                                <span class="employee-photo-wrap">
                                    <?php if ($employeeAvatarSrc !== ''): ?>
                                        <img class="employee-photo" src="<?= z10_escape($employeeAvatarSrc) ?>" onerror="this.style.display='none';" alt="" style="object-fit: cover;">
                                    <?php else: ?>
                                        <span class="employee-name-badge"><?= z10_escape((string)$employee['nazwisko']) ?></span>
                                    <?php endif; ?>
                                    <img class="employee-state-icon" src="ikony_stanow/<?= z10_escape($stateIcons[$employeeState]) ?>" alt="">
                                </span>
                            <?php else: ?>
                                <?php if ($employeeAvatarSrc !== ''): ?>
                                    <img class="employee-photo" src="<?= z10_escape($employeeAvatarSrc) ?>" onerror="this.style.display='none';" alt="" style="object-fit: cover;">
                                <?php else: ?>
                                    <span class="employee-name-badge"><?= z10_escape((string)$employee['nazwisko']) ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="map-legend mt-3 d-flex flex-wrap gap-3">
                    <strong>Stany:</strong>
                    <?php foreach ($states as $stateId => $stateName): ?>
                        <span><?= $stateId ?> — <?= z10_escape($stateName) ?></span>
                    <?php endforeach; ?>
                </div>
                <form method="post" id="positionForm" class="mt-3">
                    <input type="hidden" name="csrf_token" value="<?= z10_escape(z10_csrf_token()) ?>">
                    <input type="hidden" name="action" value="save_positions">
                    <input type="hidden" name="view_floor" value="<?= (int)$activeFloor['idpod'] ?>">
                    <input type="hidden" name="positions" id="positionsField" value="[]">
                    <button class="btn btn-success" type="submit">Zapisz pozycje z mapy i współrzędne</button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <?php elseif ($sekcja === 'tabela'): ?>
    <section class="card dashboard-section shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h4 mb-3">Ewidencja środków trwałych i wyposażenia</h2>
            <div class="row g-3 mb-3">
                <div class="col-md-7">
                    <label class="form-label" for="assetSearch">Szukaj</label>
                    <input class="form-control" type="search" id="assetSearch" placeholder="Identyfikator, nazwa, typ, uwagi...">
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="roomFilter">Filtruj po pomieszczeniu</label>
                    <select class="form-select" id="roomFilter">
                        <option value="">Wszystkie pomieszczenia</option>
                        <?php foreach ($rooms as $room): ?><option value="<?= (int)$room['idpom'] ?>"><?= z10_escape((string)$room['nazwa']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle" id="assetTable">
                    <thead><tr><th>Identyfikator</th><th>Nazwa</th><th>Typ</th><th>Pomieszczenie</th><th>Podkład</th><th>Współrzędne</th><th>Koszt</th><th>Data</th><th>Odpowiedzialny</th><th>Uwagi</th><th>Akcje</th></tr></thead>
                    <tbody>
                    <?php foreach ($allAssets as $asset): ?>
                        <?php
                        $editDate = strtotime((string)$asset['datatime']);
                        $editDateValue = $editDate === false ? '' : date('Y-m-d\TH:i', $editDate);
                        ?>
                        <tr data-room-id="<?= (int)$asset['idpom'] ?>" data-cost="<?= z10_escape((string)$asset['koszt']) ?>">
                            <td class="fw-semibold"><?= z10_escape((string)$asset['identyfikator']) ?></td>
                            <td><?= z10_escape((string)$asset['nazwa']) ?></td>
                            <td><?= z10_escape((string)($asset['typ_nazwa'] ?? '—')) ?></td>
                            <td><?= z10_escape((string)($asset['pomieszczenie'] ?? '—')) ?></td>
                            <td><?= z10_escape((string)($asset['podklad_nazwa'] ?? '—')) ?></td>
                            <td><?= number_format((float)$asset['X_srodka'], 2, '.', '') ?>, <?= number_format((float)$asset['Y_srodka'], 2, '.', '') ?></td>
                            <td><?= number_format((float)$asset['koszt'], 2, ',', ' ') ?> zł</td>
                            <td><?= z10_escape((string)$asset['datatime']) ?></td>
                            <td><?= z10_escape((string)($asset['osoba'] ?? '—')) ?></td>
                            <td><?= z10_escape((string)$asset['uwagi']) ?></td>
                            <td class="text-nowrap">
                                <button class="btn btn-outline-primary btn-sm edit-asset" type="button" data-bs-toggle="modal" data-bs-target="#editAssetModal"
                                        data-id="<?= (int)$asset['ids'] ?>"
                                        data-name="<?= z10_escape((string)$asset['nazwa']) ?>"
                                        data-identifier="<?= z10_escape((string)$asset['identyfikator']) ?>"
                                        data-name-id="<?= (int)$asset['idnazwa'] ?>"
                                        data-type-id="<?= (int)$asset['idtyp'] ?>"
                                        data-floor-id="<?= (int)$asset['idpod'] ?>"
                                        data-room-id="<?= (int)$asset['idpom'] ?>"
                                        data-cost="<?= z10_escape((string)$asset['koszt']) ?>"
                                        data-datetime="<?= z10_escape($editDateValue) ?>"
                                        data-x="<?= z10_escape((string)$asset['X_srodka']) ?>"
                                        data-y="<?= z10_escape((string)$asset['Y_srodka']) ?>"
                                    data-notes="<?= z10_escape((string)$asset['uwagi']) ?>">Edytuj</button>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= z10_escape(z10_csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_asset">
                                    <input type="hidden" name="ids" value="<?= (int)$asset['ids'] ?>">
                                    <button class="btn btn-outline-danger btn-sm" type="submit" onclick="return confirm('Usunąć ten środek?')">Usuń</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$allAssets): ?><tr><td colspan="11" class="text-center text-secondary py-4">Brak środków do wyświetlenia.</td></tr><?php endif; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="6" id="assetTotalCount">Razem: <?= count($srodki) ?></td>
                            <td id="assetTotalCost"><?= number_format($sumaKosztow, 2, ',', ' ') ?> zł</td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </section>

    <?php elseif ($sekcja === 'statusy'): ?>
        <h2 class="h4 mb-3">Statusy pracowników</h2>
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <section class="card dashboard-section shadow-sm mb-3">
                    <div class="card-body">
                        <h3 class="h5 mb-3">Zmiana stanu pracownika</h3>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= z10_escape(z10_csrf_token()) ?>">
                            <input type="hidden" name="action" value="change_state">
                            <div class="mb-3">
                                <label class="form-label" for="employee_id">Pracownik</label>
                                <select class="form-select" name="employee_id" id="employee_id" required>
                                    <?php foreach ($staff as $person): ?><option value="<?= (int)$person['idp'] ?>"><?= z10_escape((string)$person['nazwisko']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="state">Stan pracy</label>
                                <select class="form-select" name="stan" id="state" required>
                                    <?php foreach ($states as $stateId => $stateName): ?><option value="<?= $stateId ?>"><?= $stateId ?> — <?= z10_escape($stateName) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <button class="btn btn-primary" type="submit">Zapisz stan</button>
                        </form>
                    </div>
                </section>

                <section class="card dashboard-section shadow-sm">
                    <div class="card-body">
                        <h3 class="h5 mb-3">Moja pozycja na mapie</h3>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= z10_escape(z10_csrf_token()) ?>">
                            <input type="hidden" name="action" value="save_own_coordinates">
                            <div class="mb-3">
                                <label class="form-label" for="ownFloor">Przypisany podkład</label>
                                <select class="form-select" id="ownFloor" name="idpod" required>
                                    <?php foreach ($floors as $floor): ?>
                                        <option value="<?= (int)$floor['idpod'] ?>" <?= (int)($ownEmployee['idpod'] ?? 0) === (int)$floor['idpod'] ? 'selected' : '' ?>><?= z10_escape((string)$floor['nazwa']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label" for="ownX">Pozycja X (%)</label>
                                    <input class="form-control" type="number" id="ownX" name="X_pracownika" min="0" max="100" step="0.1" value="<?= max(0, min(100, (float)($ownEmployee['X_pracownika'] ?? 20))) ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label" for="ownY">Pozycja Y (%)</label>
                                    <input class="form-control" type="number" id="ownY" name="Y_pracownika" min="0" max="100" step="0.1" value="<?= max(0, min(100, (float)($ownEmployee['Y_pracownika'] ?? 25))) ?>" required>
                                </div>
                            </div>
                            <button class="btn btn-primary mt-3" type="submit">Zapisz pozycję</button>
                        </form>
                    </div>
                </section>
            </div>

            <div class="col-md-8">
                <section class="card dashboard-section shadow-sm">
                    <div class="card-body">
                        <h3 class="h5 mb-3">Pracownicy firmy</h3>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Pracownik</th>
                                        <th scope="col">Stan</th>
                                        <th scope="col">Położenie</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($staff as $person): ?>
                                    <?php
                                    $personState = (int)$person['stan'];
                                    $personAvatarSrc = getAvatarUrl($person['nazwa_pliku_fotki_pracownika'] ?? '');
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if ($personAvatarSrc !== ''): ?>
                                                    <img src="<?= z10_escape($personAvatarSrc) ?>" alt="" onerror="this.style.display='none';" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; flex-shrink: 0;">
                                                <?php else: ?>
                                                    <svg aria-hidden="true" width="38" height="38" viewBox="0 0 38 38" style="flex-shrink: 0;">
                                                        <circle cx="19" cy="19" r="19" fill="#e2e8f0"/>
                                                        <circle cx="19" cy="13" r="6" fill="#334155"/>
                                                        <path d="M7 34c.8-7 5.2-11 12-11s11.2 4 12 11" fill="#334155"/>
                                                    </svg>
                                                <?php endif; ?>
                                                <span class="fw-semibold"><?= z10_escape((string)$person['nazwisko']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if (isset($stateIcons[$personState])): ?>
                                                    <img src="ikony_stanow/<?= z10_escape($stateIcons[$personState]) ?>" alt="" width="22" height="22">
                                                <?php elseif ($personState === 1): ?>
                                                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#334155" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h1m4 0h1m-6 4h1m4 0h1m-5 7v-4h4v4"/>
                                                    </svg>
                                                <?php else: ?>
                                                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8">
                                                        <circle cx="12" cy="12" r="9"/>
                                                        <path d="M8 12h8"/>
                                                    </svg>
                                                <?php endif; ?>
                                                <span><?= z10_escape($states[$personState] ?? 'brak') ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($person['idpod']) && $personState !== 0): ?>
                                                <a href="panel.php?sekcja=mapa&amp;idpod=<?= (int)$person['idpod'] ?>&amp;highlight_idp=<?= (int)$person['idp'] ?>" class="text-decoration-none">📍 pokaż na planie</a>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$staff): ?><tr><td colspan="3" class="text-center text-secondary py-4">Brak pracowników do wyświetlenia.</td></tr><?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </div>

    <?php elseif ($sekcja === 'dodaj'): ?>
        <section class="card dashboard-section shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h4 mb-3">Dodaj wyposażenie lub środek trwały</h2>
                <?php if (!$assetNames || !$types || !$rooms || !$floors): ?>
                    <div class="alert alert-warning">Aby dodawać środki, baza musi zawierać nazwy, typy, pomieszczenia i podkład.</div>
                <?php else: ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= z10_escape(z10_csrf_token()) ?>">
                        <input type="hidden" name="action" value="add_asset">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="assetName">Nazwa</label><input class="form-control" id="assetName" name="nazwa" required></div>
                            <div class="col-md-6"><label class="form-label" for="identifier">Identyfikator</label><input class="form-control" id="identifier" name="identyfikator" required></div>
                            <div class="col-md-6">
                                <label class="form-label" for="idnazwa">Ikona / rodzaj</label>
                                <select class="form-select" name="idnazwa" id="idnazwa" required><?php foreach ($assetNames as $item): ?><option value="<?= (int)$item['idnazwa'] ?>"><?= z10_escape((string)$item['nazwa']) ?></option><?php endforeach; ?></select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="idtyp">Typ środka</label>
                                <select class="form-select" name="idtyp" id="idtyp" required><?php foreach ($types as $item): ?><option value="<?= (int)$item['idtyp'] ?>"><?= z10_escape((string)$item['nazwa']) ?></option><?php endforeach; ?></select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="idpom">Pomieszczenie</label>
                                <select class="form-select" name="idpom" id="idpom" required><?php foreach ($rooms as $item): ?><option value="<?= (int)$item['idpom'] ?>"><?= z10_escape((string)$item['nazwa']) ?></option><?php endforeach; ?></select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="idpod">Podkład</label>
                                <select class="form-select" name="idpod" id="idpod" required><?php foreach ($floors as $item): ?><option value="<?= (int)$item['idpod'] ?>" <?= (int)($activeFloor['idpod'] ?? 0) === (int)$item['idpod'] ? 'selected' : '' ?>><?= z10_escape((string)$item['nazwa']) ?></option><?php endforeach; ?></select>
                            </div>
                            <div class="col-md-4"><label class="form-label" for="cost">Wartość początkowa (zł)</label><input class="form-control" type="number" min="0" step="0.01" id="cost" name="koszt" required></div>
                            <div class="col-md-4"><label class="form-label" for="registered">Data rejestracji</label><input class="form-control" type="datetime-local" id="registered" name="datatime" value="<?= date('Y-m-d\TH:i') ?>" required></div>
                            <div class="col-md-2"><label class="form-label" for="assetX">X (%)</label><input class="form-control" type="number" min="0" max="100" step="0.1" id="assetX" name="X_srodka" value="10" required></div>
                            <div class="col-md-2"><label class="form-label" for="assetY">Y (%)</label><input class="form-control" type="number" min="0" max="100" step="0.1" id="assetY" name="Y_srodka" value="10" required></div>
                            <div class="col-12"><label class="form-label" for="notes">Uwagi</label><textarea class="form-control" id="notes" name="uwagi" rows="2"></textarea></div>
                        </div>
                        <button class="btn btn-primary mt-3" type="submit">Dodaj do ewidencji</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php elseif ($sekcja === 'admin' && $isAdmin): ?>
        <section class="card dashboard-section shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h4 mb-3">Administracja podkładami</h2>
                <form method="post" enctype="multipart/form-data" class="mb-4">
                    <input type="hidden" name="csrf_token" value="<?= z10_escape(z10_csrf_token()) ?>">
                    <input type="hidden" name="action" value="add_floor">
                    <label class="form-label" for="floorName">Nazwa podkładu</label>
                    <input class="form-control mb-2" id="floorName" name="nazwa_podkladu" required>
                    <label class="form-label" for="floorFile">Plik planu (JPG/PNG/WebP/GIF)</label>
                    <input class="form-control mb-3" type="file" id="floorFile" name="podklad_file" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif" required>
                    <button class="btn btn-primary" type="submit">Wgraj podkład</button>
                </form>
                <h3 class="h5">Zapisane podkłady</h3>
                <?php if (!$floors): ?><p class="text-secondary">Brak podkładów.</p><?php endif; ?>
                <?php foreach ($floors as $floor): ?>
                    <form method="post" class="d-flex justify-content-between align-items-center border-top py-2">
                        <input type="hidden" name="csrf_token" value="<?= z10_escape(z10_csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete_floor">
                        <input type="hidden" name="idpod" value="<?= (int)$floor['idpod'] ?>">
                        <span><?= z10_escape((string)$floor['nazwa']) ?></span>
                        <button class="btn btn-outline-danger btn-sm" type="submit" onclick="return confirm('Usunąć ten podkład?')">Usuń</button>
                    </form>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php if ($sekcja === 'tabela'): ?>
    <div class="modal fade" id="editAssetModal" tabindex="-1" aria-labelledby="editAssetTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="editAssetTitle">Edytuj środek</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?= z10_escape(z10_csrf_token()) ?>">
                        <input type="hidden" name="action" value="edit_asset">
                        <input type="hidden" name="ids" id="editId">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="editName">Nazwa</label><input class="form-control" id="editName" name="nazwa" required></div>
                            <div class="col-md-6"><label class="form-label" for="editIdentifier">Identyfikator</label><input class="form-control" id="editIdentifier" name="identyfikator" required></div>
                            <div class="col-md-6"><label class="form-label" for="editNameId">Ikona / rodzaj</label><select class="form-select" id="editNameId" name="idnazwa" required><?php foreach ($assetNames as $item): ?><option value="<?= (int)$item['idnazwa'] ?>"><?= z10_escape((string)$item['nazwa']) ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-6"><label class="form-label" for="editTypeId">Typ środka</label><select class="form-select" id="editTypeId" name="idtyp" required><?php foreach ($types as $item): ?><option value="<?= (int)$item['idtyp'] ?>"><?= z10_escape((string)$item['nazwa']) ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-6"><label class="form-label" for="editFloorId">Podkład</label><select class="form-select" id="editFloorId" name="idpod" required><?php foreach ($floors as $item): ?><option value="<?= (int)$item['idpod'] ?>"><?= z10_escape((string)$item['nazwa']) ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-6"><label class="form-label" for="editRoomId">Pomieszczenie</label><select class="form-select" id="editRoomId" name="idpom" required><?php foreach ($rooms as $item): ?><option value="<?= (int)$item['idpom'] ?>"><?= z10_escape((string)$item['nazwa']) ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-4"><label class="form-label" for="editCost">Koszt</label><input class="form-control" type="number" min="0" step="0.01" id="editCost" name="koszt" required></div>
                            <div class="col-md-4"><label class="form-label" for="editDate">Data rejestracji</label><input class="form-control" type="datetime-local" id="editDate" name="datatime" required></div>
                            <div class="col-md-2"><label class="form-label" for="editX">X (%)</label><input class="form-control" type="number" min="0" max="100" step="0.1" id="editX" name="X_srodka" required></div>
                            <div class="col-md-2"><label class="form-label" for="editY">Y (%)</label><input class="form-control" type="number" min="0" max="100" step="0.1" id="editY" name="Y_srodka" required></div>
                            <div class="col-12"><label class="form-label" for="editNotes">Uwagi</label><textarea class="form-control" id="editNotes" name="uwagi" rows="2"></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Anuluj</button>
                        <button class="btn btn-primary" type="submit">Zapisz zmiany</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.3/jquery-ui.min.js"></script>
<script>
$(function () {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
        new bootstrap.Tooltip(element);
    });

    const floorplan = document.getElementById('floorplan');
    const positionForm = document.getElementById('positionForm');
    if (floorplan && positionForm) {
        function positionAsPercent(marker) {
            const mapBounds = floorplan.getBoundingClientRect();
            const markerBounds = marker.getBoundingClientRect();
            const width = floorplan.clientWidth;
            const height = floorplan.clientHeight;
            const x = width ? ((markerBounds.left - mapBounds.left - floorplan.clientLeft) / width) * 100 : 0;
            const y = height ? ((markerBounds.top - mapBounds.top - floorplan.clientTop) / height) * 100 : 0;
            marker.dataset.x = Math.max(0, Math.min(100, x));
            marker.dataset.y = Math.max(0, Math.min(100, y));
            marker.style.left = marker.dataset.x + '%';
            marker.style.top = marker.dataset.y + '%';
        }

        $('.asset-marker, .employee-marker').draggable({
            containment: 'parent',
            scroll: false,
            drag: function (event, ui) {
                const width = floorplan.clientWidth;
                const height = floorplan.clientHeight;
                this.dataset.x = width ? Math.max(0, Math.min(100, ui.position.left / width * 100)) : 0;
                this.dataset.y = height ? Math.max(0, Math.min(100, ui.position.top / height * 100)) : 0;
            },
            stop: function () {
                positionAsPercent(this);
            }
        });

        positionForm.addEventListener('submit', function () {
            const positions = [];
            floorplan.querySelectorAll('.map-marker[data-kind][data-id]').forEach(function (marker) {
                positionAsPercent(marker);
                positions.push({
                    kind: marker.dataset.kind,
                    id: Number(marker.dataset.id),
                    x: Number(marker.dataset.x),
                    y: Number(marker.dataset.y)
                });
            });
            document.getElementById('positionsField').value = JSON.stringify(positions);
        });
    }

    const search = document.getElementById('assetSearch');
    const roomFilter = document.getElementById('roomFilter');
    if (search && roomFilter) {
        const rows = Array.from(document.querySelectorAll('#assetTable tbody tr[data-room-id]'));
        function filterAssets() {
            const query = search.value.trim().toLocaleLowerCase();
            const roomId = roomFilter.value;
            let visibleCount = 0;
            let visibleCost = 0;
            rows.forEach(function (row) {
                const matchesText = row.textContent.toLocaleLowerCase().includes(query);
                const matchesRoom = roomId === '' || row.dataset.roomId === roomId;
                row.hidden = !(matchesText && matchesRoom);
                if (!row.hidden) {
                    visibleCount += 1;
                    visibleCost += Number.parseFloat(row.dataset.cost) || 0;
                }
            });
            document.getElementById('assetTotalCount').textContent = 'Razem: ' + visibleCount;
            document.getElementById('assetTotalCost').textContent = visibleCost.toLocaleString('pl-PL', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) + ' zł';
        }
        filterAssets();
        search.addEventListener('input', filterAssets);
        roomFilter.addEventListener('change', filterAssets);
    }

    document.querySelectorAll('.edit-asset').forEach(function (button) {
        button.addEventListener('click', function () {
            const values = button.dataset;
            document.getElementById('editId').value = values.id;
            document.getElementById('editName').value = values.name;
            document.getElementById('editIdentifier').value = values.identifier;
            document.getElementById('editNameId').value = values.nameId;
            document.getElementById('editTypeId').value = values.typeId;
            document.getElementById('editFloorId').value = values.floorId;
            document.getElementById('editRoomId').value = values.roomId;
            document.getElementById('editCost').value = values.cost;
            document.getElementById('editDate').value = values.datetime;
            document.getElementById('editX').value = values.x;
            document.getElementById('editY').value = values.y;
            document.getElementById('editNotes').value = values.notes;
        });
    });
});
</script>
</body>
</html>
