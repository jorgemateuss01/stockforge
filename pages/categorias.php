<?php

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../functions/estoque.php';

exigirLogin();

$pageTitle   = 'Categorias';
$paginaAtual = 'categorias';
$mensagem    = null;
$tipoAlerta  = 'success';
$categorias  = [];

try {
    $pdo = getConexao();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $acao = $_POST['acao'] ?? '';

        switch ($acao) {
            case 'criar':
                $nome = trim($_POST['nome_categoria'] ?? '');
                if ($nome === '') {
                    $mensagem   = 'Nome da categoria não pode ficar vazio.';
                    $tipoAlerta = 'danger';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO categorias (nome_categoria) VALUES (:nome)');
                    $stmt->execute(['nome' => $nome]);
                    $mensagem = 'Categoria cadastrada com sucesso.';
                }
                break;

            case 'editar':
                $id   = (int) ($_POST['id_categoria'] ?? 0);
                $nome = trim($_POST['nome_categoria'] ?? '');
                if ($id <= 0 || $nome === '') {
                    $mensagem   = 'Dados inválidos para edição.';
                    $tipoAlerta = 'danger';
                } else {
                    $stmt = $pdo->prepare('UPDATE categorias SET nome_categoria = :nome WHERE id_categoria = :id');
                    $stmt->execute(['nome' => $nome, 'id' => $id]);
                    $mensagem = 'Categoria atualizada com sucesso.';
                }
                break;

            case 'excluir':
                $id = (int) ($_POST['id_categoria'] ?? 0);
                try {
                    $stmt = $pdo->prepare('DELETE FROM categorias WHERE id_categoria = :id');
                    $stmt->execute(['id' => $id]);
                    $mensagem = 'Categoria excluída.';
                } catch (PDOException $e) {
                    $mensagem   = 'Não é possível excluir: categoria possui produtos vinculados.';
                    $tipoAlerta = 'danger';
                }
                break;

            default:
                $mensagem   = 'Ação inválida.';
                $tipoAlerta = 'warning';
        }
    }

    $stmt = $pdo->query('SELECT id_categoria, nome_categoria FROM categorias ORDER BY nome_categoria');
    while ($row = $stmt->fetch()) {
        $categorias[] = $row;
    }
} catch (PDOException $e) {
    $mensagem   = 'Erro ao acessar categorias.';
    $tipoAlerta = 'danger';
}

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/menu.php';
?>

<h1 class="mb-4"><i class="bi bi-tags me-2"></i>Categorias</h1>

<?php if ($mensagem): ?>
    <div class="alert alert-<?= e($tipoAlerta) ?> alert-dismissible fade show">
        <?= e($mensagem) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-end mb-3">
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNovaCategoria">
        <i class="bi bi-plus-lg me-1"></i> Nova Categoria
    </button>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header">Categorias Cadastradas</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Nome</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categorias)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">Nenhuma categoria cadastrada.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categorias as $cat): ?>
                            <tr>
                                <td><?= (int) $cat['id_categoria'] ?></td>
                                <td><?= e($cat['nome_categoria']) ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditar<?= (int) $cat['id_categoria'] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" class="d-inline"
                                          onsubmit="return confirm('Excluir esta categoria?')">
                                        <input type="hidden" name="acao" value="excluir">
                                        <input type="hidden" name="id_categoria" value="<?= (int) $cat['id_categoria'] ?>">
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

<div class="modal fade" id="modalNovaCategoria" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <input type="hidden" name="acao" value="criar">
                <div class="modal-header">
                    <h5 class="modal-title">Nova Categoria</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label" for="nomeNova">Nome</label>
                    <input type="text" id="nomeNova" name="nome_categoria" class="form-control" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Cadastrar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php foreach ($categorias as $cat): ?>
    <div class="modal fade" id="modalEditar<?= (int) $cat['id_categoria'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <input type="hidden" name="acao" value="editar">
                    <input type="hidden" name="id_categoria" value="<?= (int) $cat['id_categoria'] ?>">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar Categoria</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Nome</label>
                        <input type="text" name="nome_categoria" class="form-control"
                               value="<?= e($cat['nome_categoria']) ?>" required>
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
