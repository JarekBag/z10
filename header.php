<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$currentUser = (string)($_SESSION['username'] ?? $_SESSION['nazwisko'] ?? '');
$src = $_SESSION['temp_avatar_data'] ?? '';
if (!is_string($src)) {
    $src = '';
}
$initial = $currentUser !== '' ? strtoupper(substr($currentUser, 0, 1)) : 'U';
$currentSection = (string)($currentSection ?? 'mapa');
$sectionLinks = [
    'mapa' => ['label' => 'Mapa', 'href' => 'panel.php?sekcja=mapa'],
    'tabela' => ['label' => 'Tabela środków', 'href' => 'panel.php?sekcja=tabela'],
    'statusy' => ['label' => 'Statusy pracowników', 'href' => 'panel.php?sekcja=statusy'],
    'dodaj' => ['label' => 'Dodaj środek', 'href' => 'panel.php?sekcja=dodaj'],
];
?>
<nav class="navbar navbar-expand-xl navbar-dark bg-primary shadow-sm sticky-top">
    <div class="container-fluid px-lg-4">
        <a class="navbar-brand fw-bold" href="panel.php?sekcja=mapa">Datacenter</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#datacenterNavigation" aria-controls="datacenterNavigation" aria-expanded="false" aria-label="Otwórz menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="datacenterNavigation">
            <ul class="navbar-nav me-auto mb-2 mb-xl-0">
                <?php foreach ($sectionLinks as $sectionKey => $link): ?>
                    <li class="nav-item"><a class="nav-link <?= $currentSection === $sectionKey ? 'active' : '' ?>" href="<?= z10_escape($link['href']) ?>" <?= $currentSection === $sectionKey ? 'aria-current="page"' : '' ?>><?= z10_escape($link['label']) ?></a></li>
                <?php endforeach; ?>
                <?php if (z10_is_admin()): ?><li class="nav-item"><a class="nav-link <?= $currentSection === 'admin' ? 'active' : '' ?>" href="panel.php?sekcja=admin" <?= $currentSection === 'admin' ? 'aria-current="page"' : '' ?>>Administracja</a></li><?php endif; ?>
            </ul>
            <div class="d-flex align-items-center text-white navbar-nav ms-auto small">
                <?php if ($src !== ''): ?>
                    <img src="<?= z10_escape($src) ?>" alt="Avatar"
                         class="rounded-circle border border-light me-2 shadow-sm"
                         style="width: 34px; height: 34px; object-fit: cover;">
                <?php else: ?>
                    <div class="rounded-circle bg-white border border-light me-2 d-flex align-items-center justify-content-center shadow-sm text-primary fw-bold" style="width: 34px; height: 34px; font-size: 14px; line-height: 1;">
                        <?= z10_escape($initial) ?>
                    </div>
                <?php endif; ?>
                <span class="me-3">Zalogowany: <b><?= z10_escape($currentUser) ?></b></span>
                <a class="btn btn-outline-light btn-sm fw-bold shadow-sm" href="logout.php">Wyloguj</a>
            </div>
        </div>
    </div>
</nav>
