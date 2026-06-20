<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function usuarioLogado(): bool
{
    return isset($_SESSION['id_usuario']) && $_SESSION['id_usuario'] > 0;
}

function exigirLogin(): void
{
    if (!usuarioLogado()) {
        header('Location: ' . urlBase() . 'pages/login.php');
        exit;
    }
}

function urlBase(): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir    = str_replace('\\', '/', dirname($script));

    if (strpos($dir, '/pages') !== false) {
        $dir = dirname($dir);
    }

    return rtrim($dir, '/') . '/';
}

function fazerLogout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}
