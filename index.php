<?php

require_once __DIR__ . '/config/auth.php';

$paginasPermitidas = [
    'dashboard',
    'produtos',
    'categorias',
    'fornecedores',
    'movimentacoes',
    'pesquisa',
    'relatorios',
    'sobre',
];

$page = $_GET['page'] ?? 'dashboard';

switch ($page) {
    case 'dashboard':
    case 'produtos':
    case 'categorias':
    case 'fornecedores':
    case 'movimentacoes':
    case 'pesquisa':
    case 'relatorios':
    case 'sobre':
        if (in_array($page, $paginasPermitidas, true)) {
            require __DIR__ . '/pages/' . $page . '.php';
            exit;
        }
        break;
    default:
        break;
}

if (usuarioLogado()) {
    header('Location: ' . urlBase() . 'pages/dashboard.php');
} else {
    header('Location: ' . urlBase() . 'pages/login.php');
}
exit;
