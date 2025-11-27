<?php
declare(strict_types=1);

/* ------------------  SESIÓN  ------------------ */
// Solo inicia la sesión si aún no existe
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------------  CONFIGURACIÓN  --------------- */
const TIMEOUT    = 1800;        // 30 min
const RUTA_LOGIN = 'login.html';// usa ruta relativa ("/" apunta al doc‑root)

/* ----------------  VALIDACIÓN  ----------------- */
function usuarioAutenticado(): bool
{
    // ¿hay id guardado?
    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }

    // ¿Inactividad?
    if (time() - ($_SESSION['ultimo_mov'] ?? 0) > TIMEOUT) {
        cerrarSesion();
        return false;
    }

    // Actualiza timestamp y OK
    $_SESSION['ultimo_mov'] = time();
    return true;
}

/* ---------   FORZAR LOGIN SI NO EXISTE   ------- */
function requerirLogin(): void
{
    if (!usuarioAutenticado()) {
        header('Location: ' . RUTA_LOGIN . '?exp=1');
        exit;
    }
}

/* ---------------  CIERRE LIMPIO  --------------- */
function cerrarSesion(): void
{
    $_SESSION = [];

    // Borra la cookie de sesión si la hay
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),     // nombre
            '',                 // valor vacío
            time() - 42000,     // expirada
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}
