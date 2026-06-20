<?php

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../functions/estoque.php';

exigirLogin();

$pageTitle   = 'Produtos';
$paginaAtual = 'produtos';
$mensagem    = null;
$tipoAlerta  = 'success';
$produtos    = [];
$categorias  = [];
$fornecedores = [];
$fornecedoresPorProduto = [];

function atualizarFornecedoresDoProduto(PDO $pdo, int $idProduto, int $idPrincipal, array $idsMarcados): void
{
    $ids = array_unique(array_merge($idsMarcados, [$idPrincipal]));
    $ids = array_filter(array_map('intval', $ids));

    $pdo->prepare('DELETE FROM produto_fornecedor WHERE id_produto = :id')
        ->execute(['id' => $idProduto]);

    $stmt = $pdo->prepare(
        'INSERT INTO produto_fornecedor (id_produto, id_fornecedor) VALUES (:id_produto, :id_fornecedor)'
    );

    foreach ($ids as $idForn) {
        if ($idForn > 0) {
            $stmt->execute(['id_produto' => $idProduto, 'id_fornecedor' => $idForn]);
        }
    }
}

try {
    $pdo = getConexao();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $acao = $_POST['acao'] ?? '';

        switch ($acao) {
            case 'criar':
            case 'editar':
                $dados = [
                    'nome'          => trim($_POST['nome'] ?? ''),
                    'descricao'     => trim($_POST['descricao'] ?? ''),
                    'preco'         => $_POST['preco'] ?? '',
                    'preco_custo'   => $_POST['preco_custo'] ?? '0',
                    'quantidade'    => $_POST['quantidade'] ?? '',
                    'id_categoria'  => $_POST['id_categoria'] ?? '',
                    'id_fornecedor' => $_POST['id_fornecedor'] ?? '',
                ];
                $fornMarcados = array_map('intval', $_POST['fornecedores_extra'] ?? []);
                $idEdit       = (int) ($_POST['id_produto'] ?? 0);
                $validacao    = validarProduto($dados, $pdo, $acao === 'editar' ? $idEdit : null);

                if (!$validacao['valido']) {
                    $mensagem   = $validacao['erro'];
                    $tipoAlerta = 'danger';
                } elseif ($acao === 'criar') {
                    $stmt = $pdo->prepare(
                        'INSERT INTO produtos (nome, descricao, preco, preco_custo, quantidade, id_categoria, id_fornecedor)
                         VALUES (:nome, :descricao, :preco, :preco_custo, :quantidade, :id_categoria, :id_fornecedor)'
                    );
                    $stmt->execute([
                        'nome'          => $dados['nome'],
                        'descricao'     => $dados['descricao'] !== '' ? $dados['descricao'] : null,
                        'preco'         => (float) $dados['preco'],
                        'preco_custo'   => (float) $dados['preco_custo'],
                        'quantidade'    => (int) $dados['quantidade'],
                        'id_categoria'  => (int) $dados['id_categoria'],
                        'id_fornecedor' => (int) $dados['id_fornecedor'],
                    ]);
                    $idNovo = (int) $pdo->lastInsertId();
                    atualizarFornecedoresDoProduto($pdo, $idNovo, (int) $dados['id_fornecedor'], $fornMarcados);
                    $mensagem = 'Produto cadastrado com sucesso.';
                } else {
                    if ($idEdit <= 0) {
                        $mensagem   = 'Produto inválido para edição.';
                        $tipoAlerta = 'danger';
                        break;
                    }
                    $stmt = $pdo->prepare(
                        'UPDATE produtos SET nome = :nome, descricao = :descricao, preco = :preco,
                         preco_custo = :preco_custo, quantidade = :quantidade,
                         id_categoria = :id_categoria, id_fornecedor = :id_fornecedor
                         WHERE id_produto = :id'
                    );
                    $stmt->execute([
                        'nome'          => $dados['nome'],
                        'descricao'     => $dados['descricao'] !== '' ? $dados['descricao'] : null,
                        'preco'         => (float) $dados['preco'],
                        'preco_custo'   => (float) $dados['preco_custo'],
                        'quantidade'    => (int) $dados['quantidade'],
                        'id_categoria'  => (int) $dados['id_categoria'],
                        'id_fornecedor' => (int) $dados['id_fornecedor'],
                        'id'            => $idEdit,
                    ]);
                    atualizarFornecedoresDoProduto($pdo, $idEdit, (int) $dados['id_fornecedor'], $fornMarcados);
                    $mensagem = 'Produto atualizado com sucesso.';
                }
                break;

            case 'excluir':
                $id = (int) ($_POST['id_produto'] ?? 0);
                if ($id > 0) {
                    $stmt = $pdo->prepare('DELETE FROM produtos WHERE id_produto = :id');
                    $stmt->execute(['id' => $id]);
                    $mensagem = 'Produto excluído.';
                }
                break;

            default:
                $mensagem   = 'Ação inválida.';
                $tipoAlerta = 'warning';
        }
    }

    $produtos = carregarProdutos($pdo);

    $stmtCat = $pdo->query('SELECT id_categoria, nome_categoria FROM categorias ORDER BY nome_categoria');
    while ($row = $stmtCat->fetch()) {
        $categorias[] = $row;
    }

    $stmtForn = $pdo->query('SELECT id_fornecedor, nome FROM fornecedores ORDER BY nome');
    while ($row = $stmtForn->fetch()) {
        $fornecedores[] = $row;
    }

    $stmtPf = $pdo->query('SELECT id_produto, id_fornecedor FROM produto_fornecedor');
    while ($row = $stmtPf->fetch()) {
        $pid = (int) $row['id_produto'];
        if (!isset($fornecedoresPorProduto[$pid])) {
            $fornecedoresPorProduto[$pid] = [];
        }
        $fornecedoresPorProduto[$pid][] = (int) $row['id_fornecedor'];
    }
} catch (PDOException $e) {
    $mensagem   = 'Erro ao acessar produtos.';
    $tipoAlerta = 'danger';
}

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/menu.php';
?>

<h1 class="mb-4"><i class="bi bi-box-seam me-2"></i>Produtos</h1>

<?php if ($mensagem): ?>
    <div class="alert alert-<?= e($tipoAlerta) ?> alert-dismissible fade show">
        <?= e($mensagem) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-end mb-3">
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNovoProduto">
        <i class="bi bi-plus-lg me-1"></i> Novo Produto
    </button>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header">Produtos Cadastrados</div>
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
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($produtos)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Nenhum produto cadastrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($produtos as $p): ?>
                            <?php
                            $qtd = (int) $p['quantidade'];
                            $labelEstoque = $qtd === 0 ? 'Esgotado' : ($qtd < 10 ? 'Baixo' : 'Normal');
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e($p['nome']) ?></strong>
                                    <?php if (!empty($p['descricao'])): ?>
                                        <br><small class="text-muted"><?= e($p['descricao']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($p['nome_categoria']) ?></td>
                                <td><?= e($p['nome_fornecedor']) ?></td>
                                <td><?= formatarMoeda((float) $p['preco']) ?></td>
                                <td>
                                    <span class="badge <?= badgeEstoque($qtd) ?>"><?= $qtd ?> — <?= $labelEstoque ?></span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditar<?= (int) $p['id_produto'] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" class="d-inline"
                                          onsubmit="return confirm('Excluir este produto?')">
                                        <input type="hidden" name="acao" value="excluir">
                                        <input type="hidden" name="id_produto" value="<?= (int) $p['id_produto'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$formProdutoFields = function (string $prefix, array $valores = [], array $fornSelecionados = []) use ($categorias, $fornecedores): void {
    ?>
    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label">Nome</label>
            <input type="text" name="nome" class="form-control" value="<?= e($valores['nome'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Quantidade</label>
            <input type="number" name="quantidade" class="form-control" min="0"
                   value="<?= (int) ($valores['quantidade'] ?? 0) ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label">Descrição</label>
            <textarea name="descricao" class="form-control" rows="2"><?= e($valores['descricao'] ?? '') ?></textarea>
        </div>
        <div class="col-md-4">
            <label class="form-label">Preço de venda</label>
            <input type="number" name="preco" class="form-control" step="0.01" min="0"
                   value="<?= e((string) ($valores['preco'] ?? '')) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Preço de custo</label>
            <input type="number" name="preco_custo" class="form-control" step="0.01" min="0"
                   value="<?= e((string) ($valores['preco_custo'] ?? '0')) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Categoria</label>
            <select name="id_categoria" class="form-select" required>
                <option value="">Selecione...</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int) $cat['id_categoria'] ?>"
                        <?= ((int) ($valores['id_categoria'] ?? 0) === (int) $cat['id_categoria']) ? 'selected' : '' ?>>
                        <?= e($cat['nome_categoria']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Fornecedor principal</label>
            <select name="id_fornecedor" class="form-select" required>
                <option value="">Selecione...</option>
                <?php foreach ($fornecedores as $forn): ?>
                    <option value="<?= (int) $forn['id_fornecedor'] ?>"
                        <?= ((int) ($valores['id_fornecedor'] ?? 0) === (int) $forn['id_fornecedor']) ? 'selected' : '' ?>>
                        <?= e($forn['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Outros fornecedores</label>
            <div class="border rounded p-2" style="max-height: 120px; overflow-y: auto;">
                <?php foreach ($fornecedores as $forn): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox"
                               name="fornecedores_extra[]"
                               value="<?= (int) $forn['id_fornecedor'] ?>"
                               id="<?= e($prefix) ?>_forn_<?= (int) $forn['id_fornecedor'] ?>"
                            <?= in_array((int) $forn['id_fornecedor'], $fornSelecionados, true) ? 'checked' : '' ?>>
                        <label class="form-check-label"
                               for="<?= e($prefix) ?>_forn_<?= (int) $forn['id_fornecedor'] ?>">
                            <?= e($forn['nome']) ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
};
?>

<div class="modal fade" id="modalNovoProduto" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post">
                <input type="hidden" name="acao" value="criar">
                <div class="modal-header">
                    <h5 class="modal-title">Novo Produto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php $formProdutoFields('novo'); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Cadastrar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php foreach ($produtos as $p): ?>
    <?php $fornProd = $fornecedoresPorProduto[(int) $p['id_produto']] ?? [(int) $p['id_fornecedor']]; ?>
    <div class="modal fade" id="modalEditar<?= (int) $p['id_produto'] ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="post">
                    <input type="hidden" name="acao" value="editar">
                    <input type="hidden" name="id_produto" value="<?= (int) $p['id_produto'] ?>">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar Produto</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <?php $formProdutoFields('edit' . $p['id_produto'], $p, $fornProd); ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
