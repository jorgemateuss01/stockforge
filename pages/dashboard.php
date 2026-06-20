<?php

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../functions/estoque.php';

exigirLogin();

$pageTitle   = 'Dashboard';
$paginaAtual = 'dashboard';
$erro        = null;
$produtos    = [];

$labelsCards = [
    'produtos'     => ['titulo' => 'Total de Produtos', 'icone' => 'bi-box-seam',       'cor' => 'primary'],
    'baixoEstoque' => ['titulo' => 'Baixo Estoque',     'icone' => 'bi-exclamation-triangle', 'cor' => 'warning'],
    'entradas'     => ['titulo' => 'Entradas',          'icone' => 'bi-arrow-down-circle', 'cor' => 'success'],
    'saidas'       => ['titulo' => 'Saídas',            'icone' => 'bi-arrow-up-circle',   'cor' => 'danger'],
];

try {
    $pdo = getConexao();

    $stmtTotal = $pdo->query('SELECT COUNT(*) AS total FROM produtos');
    $totalProdutos = (int) $stmtTotal->fetch()['total'];

    $stmtBaixo = $pdo->query('SELECT COUNT(*) AS total FROM produtos WHERE quantidade < 10');
    $baixoEstoque = (int) $stmtBaixo->fetch()['total'];

    $stmtEnt = $pdo->query("SELECT COALESCE(SUM(quantidade), 0) AS total FROM movimentacoes WHERE tipo_movimentacao = 'entrada'");
    $entradas = (int) $stmtEnt->fetch()['total'];

    $stmtSai = $pdo->query("SELECT COALESCE(SUM(quantidade), 0) AS total FROM movimentacoes WHERE tipo_movimentacao = 'saida'");
    $saidas = (int) $stmtSai->fetch()['total'];

    $estatisticas = [
        'produtos'     => $totalProdutos,
        'baixoEstoque' => $baixoEstoque,
        'entradas'     => $entradas,
        'saidas'       => $saidas,
    ];

    $produtos = carregarProdutos($pdo);
    $criticos = verificarEstoqueMinimo($produtos, 10);
    $valorEstoque = calcularValorEstoque($produtos);

} catch (PDOException $e) {
    $erro = 'Erro ao carregar dashboard. Verifique a conexão com o banco de dados.';
    $estatisticas = [
        'produtos'     => 0,
        'baixoEstoque' => 0,
        'entradas'     => 0,
        'saidas'       => 0,
    ];
    $criticos = [];
    $valorEstoque = 0;
}

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/menu.php';
?>

<h1 class="mb-4"><i class="bi bi-speedometer2 me-2"></i>Dashboard</h1>

<?php if ($erro): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?= e($erro) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php foreach ($estatisticas as $chave => $valor): ?>
        <?php $info = $labelsCards[$chave]; ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 card-stat bg-<?= e($info['cor']) ?>-subtle">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small"><?= e($info['titulo']) ?></p>
                            <h3 class="mb-0 fw-bold"><?= (int) $valor ?></h3>
                        </div>
                        <i class="bi <?= e($info['icone']) ?> fs-1 text-<?= e($info['cor']) ?> opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-currency-dollar me-1"></i> Valor do Estoque
            </div>
            <div class="card-body">
                <p class="display-6 mb-0"><?= formatarMoeda($valorEstoque) ?></p>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-warning text-dark">
                <i class="bi bi-exclamation-triangle me-1"></i> Produtos com Estoque Crítico (&lt; 10)
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Produto</th>
                                <th>Categoria</th>
                                <th>Qtd</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($criticos)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Nenhum produto crítico.</td></tr>
                            <?php else: ?>
                                <?php for ($i = 0; $i < count($criticos); $i++): ?>
                                    <?php $p = $criticos[$i]; ?>
                                    <tr>
                                        <td><?= e($p['nome']) ?></td>
                                        <td><?= e($p['nome_categoria']) ?></td>
                                        <td><?= (int) $p['quantidade'] ?></td>
                                        <td>
                                            <span class="badge <?= badgeEstoque((int) $p['quantidade']) ?>">
                                                <?php if ((int) $p['quantidade'] === 0): ?>
                                                    Esgotado
                                                <?php elseif ((int) $p['quantidade'] < 10): ?>
                                                    Baixo
                                                <?php endif; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endfor; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
