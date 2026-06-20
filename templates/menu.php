<?php
$menuItens = [
    'dashboard'     => ['label' => 'Dashboard',     'icon' => 'bi-speedometer2',   'url' => 'dashboard.php'],
    'produtos'      => ['label' => 'Produtos',      'icon' => 'bi-box-seam',         'url' => 'produtos.php'],
    'categorias'    => ['label' => 'Categorias',    'icon' => 'bi-tags',             'url' => 'categorias.php'],
    'fornecedores'  => ['label' => 'Fornecedores',  'icon' => 'bi-truck',            'url' => 'fornecedores.php'],
    'movimentacoes' => ['label' => 'Movimentações', 'icon' => 'bi-arrow-left-right', 'url' => 'movimentacoes.php'],
    'pesquisa'      => ['label' => 'Pesquisa',      'icon' => 'bi-search',           'url' => 'pesquisa.php'],
    'relatorios'    => ['label' => 'Relatórios',    'icon' => 'bi-graph-up',         'url' => 'relatorios.php'],
    'sobre'         => ['label' => 'Sobre',         'icon' => 'bi-info-circle',      'url' => 'sobre.php'],
];
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?= urlBase() ?>pages/dashboard.php">
            <i class="bi bi-boxes me-1"></i> StockForge
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php foreach ($menuItens as $chave => $item): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= ($paginaAtual ?? '') === $chave ? ' active' : '' ?>"
                           href="<?= urlBase() ?>pages/<?= e($item['url']) ?>">
                            <i class="bi <?= e($item['icon']) ?> me-1"></i><?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <ul class="navbar-nav">
                <?php if (usuarioLogado()): ?>
                    <li class="nav-item">
                        <span class="nav-link text-light">
                            <i class="bi bi-person-circle me-1"></i>
                            <?= e($_SESSION['nome_usuario'] ?? 'Usuário') ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-warning" href="<?= urlBase() ?>logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i> Sair
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container-fluid py-4 flex-grow-1">
