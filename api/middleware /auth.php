<?php
function requireAuth(): array {
    if (empty($_SESSION['user'])) {
        jsonResponse(false, null, 'Sesi berakhir, silakan login ulang', 401);
    }
    return $_SESSION['user'];
}

function requireModul(string $modUrl): void {
    requireAuth();
    $allowed = array_column($_SESSION['modules'] ?? [], 'modUrl');
    if (!in_array($modUrl, $allowed, true)) {
        jsonResponse(false, null, 'Akses modul ditolak', 403);
    }
}
