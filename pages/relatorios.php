<?php

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../functions/estoque.php';

exigirLogin();

$pageTitle   = 'Relatórios';
$paginaAtual = 'relatorios';
$erro        = null;
$produtos    = [];
$movimentacoes = [];
$valorEstoque = 0;
$lucroPotencial = 0;
$resumoMov = ['entrada' => 0, 'saida' => 0, 'total_registros' => 0];

try {
    $pdo = getConexao();

    $produtos = carregarProdutos($pdo);
    $valorEstoque   = calcularValorEstoque($produtos);
    $lucroPotencial = calcularLucro($produtos);

    $stmtMov = $pdo->query(
        "SELECT tipo_movimentacao, COUNT(*) AS qtd_registros, COALESCE(SUM(quantidade), 0) AS total_unidades
         FROM movimentacoes GROUP BY tipo_movimentacao"
    );
    while ($row = $stmtMov->fetch()) {
        $tipo = $row['tipo_movimentacao'];
        $resumoMov[$tipo] = (int) $row['total_unidades'];
        $resumoMov['total_registros'] += (int) $row['qtd_registros'];
    }

    $sql = '
        SELECT m.id_mov, m.tipo_movimentacao, m.quantidade, m.data_mov, p.nome AS nome_produto
        FROM movimentacoes m
        INNER JOIN produtos p ON m.id_produto = p.id_produto
        ORDER BY m.data_mov DESC LIMIT 10
    ';
    $stmt = $pdo->query($sql);
    while ($row = $stmt->fetch()) {
        $movimentacoes[] = $row;
    }
} catch (PDOException $e) {
    $erro = 'Erro ao gerar relatórios.';
}

$labelsBadge = [
    ['qtd' => 0, 'texto' => 'Esgotado', 'classe' => 'bg-danger'],
    ['qtd' => 5, 'texto' => 'Crítico', 'classe' => 'bg-warning text-dark'],
    ['qtd' => 15, 'texto' => 'Normal', 'classe' => 'bg-success'],
];

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/menu.php';
?>

<h1 class="mb-4"><i class="bi bi-graph-up me-2"></i>Relatórios</h1>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?= e($erro) ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-primary text-white">Valor do Estoque</div>
            <div class="card-body">
                <p class="display-6 mb-0"><?= formatarMoeda($valorEstoque) ?></p>
                <small class="text-muted">Soma preço × quantidade</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-success text-white">Lucro Potencial</div>
            <div class="card-body">
                <p class="display-6 mb-0"><?= formatarMoeda($lucroPotencial) ?></p>
                <small class="text-muted">Margem estimada no estoque atual</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-info text-white">Movimentações</div>
            <div class="card-body">
                <p class="mb-1"><strong>Entradas:</strong> <?= (int) ($resumoMov['entrada'] ?? 0) ?> un.</p>
                <p class="mb-1"><strong>Saídas:</strong> <?= (int) ($resumoMov['saida'] ?? 0) ?> un.</p>
                <p class="mb-0 text-muted"><small><?= (int) $resumoMov['total_registros'] ?> registro(s)</small></p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-header">Status do estoque</div>
            <div class="card-body">
                <?php for ($i = 0; $i < count($labelsBadge); $i++): ?>
                    <span class="badge <?= e($labelsBadge[$i]['classe']) ?> me-2 mb-2">
                        <?= e($labelsBadge[$i]['texto']) ?>
                    </span>
                <?php endfor; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-header">Produtos por Status de Estoque</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr><th>Produto</th><th>Qtd</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php for ($i = 0; $i < min(8, count($produtos)); $i++): ?>
                                <?php
                                $p   = $produtos[$i];
                                $qtd = (int) $p['quantidade'];
                                $txt = $qtd === 0 ? 'Esgotado' : ($qtd < 10 ? 'Baixo' : 'Normal');
                                ?>
                                <tr>
                                    <td><?= e($p['nome']) ?></td>
                                    <td><?= $qtd ?></td>
                                    <td>
                                        <span class="badge <?= badgeEstoque($qtd) ?>"><?= e($txt) ?></span>
                                    </td>
                                </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header">Últimas Movimentações</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Data</th>
                        <th>Produto</th>
                        <th>Tipo</th>
                        <th>Qtd</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movimentacoes)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">Sem movimentações.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movimentacoes as $mov): ?>
                            <tr>
                                <td><?= e(date('d/m/Y H:i', strtotime($mov['data_mov']))) ?></td>
                                <td><?= e($mov['nome_produto']) ?></td>
                                <td>
                                    <span class="badge <?= $mov['tipo_movimentacao'] === 'entrada' ? 'bg-success' : 'bg-danger' ?>">
                                        <?= $mov['tipo_movimentacao'] === 'entrada' ? 'Entrada' : 'Saída' ?>
                                    </span>
                                </td>
                                <td><?= (int) $mov['quantidade'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
