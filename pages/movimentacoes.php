<?php

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../functions/estoque.php';

exigirLogin();

$pageTitle      = 'Movimentações';
$paginaAtual    = 'movimentacoes';
$mensagem       = null;
$tipoAlerta     = 'success';
$produtos       = [];
$movimentacoes  = [];

try {
    $pdo = getConexao();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $acao       = $_POST['acao'] ?? '';
        $idProduto  = (int) ($_POST['id_produto'] ?? 0);
        $quantidade = (int) ($_POST['quantidade'] ?? 0);
        $tipo       = $_POST['tipo_movimentacao'] ?? '';

        switch ($acao) {
            case 'registrar':
                if ($tipo === 'entrada') {
                    $resultado = registrarEntrada($pdo, $idProduto, $quantidade);
                } elseif ($tipo === 'saida') {
                    $resultado = registrarSaida($pdo, $idProduto, $quantidade);
                } else {
                    $resultado = ['sucesso' => false, 'mensagem' => 'Tipo de movimentação inválido.'];
                }

                if ($resultado['sucesso']) {
                    $mensagem = $resultado['mensagem'];
                } else {
                    $mensagem   = $resultado['mensagem'];
                    $tipoAlerta = 'danger';
                }
                break;

            default:
                $mensagem   = 'Ação inválida.';
                $tipoAlerta = 'warning';
        }
    }

    $produtos = carregarProdutos($pdo);

    $sql = '
        SELECT m.id_mov, m.tipo_movimentacao, m.quantidade, m.data_mov,
               p.nome AS nome_produto, p.quantidade AS estoque_atual
        FROM movimentacoes m
        INNER JOIN produtos p ON m.id_produto = p.id_produto
        ORDER BY m.data_mov DESC
    ';
    $stmt = $pdo->query($sql);
    while ($row = $stmt->fetch()) {
        $movimentacoes[] = $row;
    }
} catch (PDOException $e) {
    $mensagem   = 'Erro ao acessar movimentações.';
    $tipoAlerta = 'danger';
}

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/menu.php';
?>

<h1 class="mb-4"><i class="bi bi-arrow-left-right me-2"></i>Movimentações</h1>

<?php if ($mensagem): ?>
    <div class="alert alert-<?= e($tipoAlerta) ?> alert-dismissible fade show">
        <?= e($mensagem) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-plus-circle me-1"></i> Registrar Movimentação
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="acao" value="registrar">
                    <div class="mb-3">
                        <label class="form-label">Produto</label>
                        <select name="id_produto" class="form-select" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($produtos as $p): ?>
                                <option value="<?= (int) $p['id_produto'] ?>">
                                    <?= e($p['nome']) ?> (estoque: <?= (int) $p['quantidade'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tipo</label>
                        <select name="tipo_movimentacao" class="form-select" required>
                            <option value="entrada">Entrada</option>
                            <option value="saida">Saída</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantidade</label>
                        <input type="number" name="quantidade" class="form-control" min="1" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-check-lg me-1"></i> Registrar
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header">Resumo</div>
            <div class="card-body">
                <?php
                $totalEntradas = 0;
                $totalSaidas   = 0;
                foreach ($movimentacoes as $mov) {
                    if ($mov['tipo_movimentacao'] === 'entrada') {
                        $totalEntradas += (int) $mov['quantidade'];
                    } else {
                        $totalSaidas += (int) $mov['quantidade'];
                    }
                }
                ?>
                <div class="row text-center g-3">
                    <div class="col-6">
                        <span class="badge bg-success fs-6">Entradas: <?= $totalEntradas ?></span>
                    </div>
                    <div class="col-6">
                        <span class="badge bg-danger fs-6">Saídas: <?= $totalSaidas ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header">Histórico de Movimentações</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Data</th>
                        <th>Produto</th>
                        <th>Tipo</th>
                        <th>Quantidade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movimentacoes)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Nenhuma movimentação registrada.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movimentacoes as $mov): ?>
                            <tr>
                                <td><?= (int) $mov['id_mov'] ?></td>
                                <td><?= e(date('d/m/Y H:i', strtotime($mov['data_mov']))) ?></td>
                                <td><?= e($mov['nome_produto']) ?></td>
                                <td>
                                    <?php if ($mov['tipo_movimentacao'] === 'entrada'): ?>
                                        <span class="badge bg-success">Entrada</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Saída</span>
                                    <?php endif; ?>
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
