<?php

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../functions/estoque.php';

exigirLogin();

$pageTitle   = 'Pesquisa';
$paginaAtual = 'pesquisa';
$produtos    = [];
$categorias  = [];
$fornecedores = [];
$erro        = null;

$filtros = [
    'termo'            => trim($_GET['termo'] ?? ''),
    'id_categoria'     => (int) ($_GET['id_categoria'] ?? 0),
    'id_fornecedor'    => (int) ($_GET['id_fornecedor'] ?? 0),
    'baixo_estoque'    => isset($_GET['baixo_estoque']),
    'preco_alto'       => isset($_GET['preco_alto']),
    'sem_movimentacao' => isset($_GET['sem_movimentacao']),
];

try {
    $pdo = getConexao();

    $todosProdutos = carregarProdutos($pdo);
    $produtos      = filtrarProdutos($todosProdutos, $filtros);

    $stmtCat = $pdo->query('SELECT id_categoria, nome_categoria FROM categorias ORDER BY nome_categoria');
    while ($row = $stmtCat->fetch()) {
        $categorias[] = $row;
    }

    $stmtForn = $pdo->query('SELECT id_fornecedor, nome FROM fornecedores ORDER BY nome');
    while ($row = $stmtForn->fetch()) {
        $fornecedores[] = $row;
    }
} catch (PDOException $e) {
    $erro = 'Erro ao pesquisar produtos.';
}

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/menu.php';
?>

<h1 class="mb-4"><i class="bi bi-search me-2"></i>Pesquisa de Produtos</h1>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?= e($erro) ?></div>
<?php endif; ?>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header">Filtros</div>
    <div class="card-body">
        <form method="get" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Nome do produto</label>
                <input type="text" name="termo" class="form-control"
                       value="<?= e($filtros['termo']) ?>" placeholder="Buscar por nome...">
            </div>
            <div class="col-md-4">
                <label class="form-label">Categoria</label>
                <select name="id_categoria" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int) $cat['id_categoria'] ?>"
                            <?= $filtros['id_categoria'] === (int) $cat['id_categoria'] ? 'selected' : '' ?>>
                            <?= e($cat['nome_categoria']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Fornecedor</label>
                <select name="id_fornecedor" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($fornecedores as $forn): ?>
                        <option value="<?= (int) $forn['id_fornecedor'] ?>"
                            <?= $filtros['id_fornecedor'] === (int) $forn['id_fornecedor'] ? 'selected' : '' ?>>
                            <?= e($forn['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="baixo_estoque" id="baixo_estoque"
                        <?= $filtros['baixo_estoque'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="baixo_estoque">Estoque &lt; 10</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="preco_alto" id="preco_alto"
                        <?= $filtros['preco_alto'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="preco_alto">Preço &gt; R$ 100</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="sem_movimentacao" id="sem_movimentacao"
                        <?= $filtros['sem_movimentacao'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="sem_movimentacao">Sem movimentação</label>
                </div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i> Pesquisar
                </button>
                <a href="pesquisa.php" class="btn btn-outline-secondary">Limpar</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Resultados</span>
        <span class="badge bg-secondary"><?= count($produtos) ?> produto(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Produto</th>
                        <th>Categoria</th>
                        <th>Fornecedor</th>
                        <th>Preço</th>
                        <th>Estoque</th>
                        <th>Movimentações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($produtos)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Nenhum produto encontrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($produtos as $p): ?>
                            <?php $qtd = (int) $p['quantidade']; ?>
                            <tr>
                                <td><?= e($p['nome']) ?></td>
                                <td><?= e($p['nome_categoria']) ?></td>
                                <td><?= e($p['nome_fornecedor']) ?></td>
                                <td><?= formatarMoeda((float) $p['preco']) ?></td>
                                <td>
                                    <span class="badge <?= badgeEstoque($qtd) ?>"><?= $qtd ?></span>
                                </td>
                                <td><?= (int) ($p['total_movimentacoes'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
