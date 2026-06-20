<?php

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../functions/estoque.php';

exigirLogin();

$pageTitle    = 'Fornecedores';
$paginaAtual  = 'fornecedores';
$mensagem     = null;
$tipoAlerta   = 'success';
$fornecedores = [];

try {
    $pdo = getConexao();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $acao = $_POST['acao'] ?? '';

        switch ($acao) {
            case 'criar':
                $nome     = trim($_POST['nome'] ?? '');
                $telefone = trim($_POST['telefone'] ?? '');
                $email    = trim($_POST['email'] ?? '');

                if ($nome === '') {
                    $mensagem   = 'Nome do fornecedor é obrigatório.';
                    $tipoAlerta = 'danger';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO fornecedores (nome, telefone, email) VALUES (:nome, :telefone, :email)'
                    );
                    $stmt->execute([
                        'nome'     => $nome,
                        'telefone' => $telefone !== '' ? $telefone : null,
                        'email'    => $email !== '' ? $email : null,
                    ]);
                    $mensagem = 'Fornecedor cadastrado com sucesso.';
                }
                break;

            case 'editar':
                $id       = (int) ($_POST['id_fornecedor'] ?? 0);
                $nome     = trim($_POST['nome'] ?? '');
                $telefone = trim($_POST['telefone'] ?? '');
                $email    = trim($_POST['email'] ?? '');

                if ($id <= 0 || $nome === '') {
                    $mensagem   = 'Dados inválidos para edição.';
                    $tipoAlerta = 'danger';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE fornecedores SET nome = :nome, telefone = :telefone, email = :email
                         WHERE id_fornecedor = :id'
                    );
                    $stmt->execute([
                        'nome'     => $nome,
                        'telefone' => $telefone !== '' ? $telefone : null,
                        'email'    => $email !== '' ? $email : null,
                        'id'       => $id,
                    ]);
                    $mensagem = 'Fornecedor atualizado com sucesso.';
                }
                break;

            case 'excluir':
                $id = (int) ($_POST['id_fornecedor'] ?? 0);
                try {
                    $stmt = $pdo->prepare('DELETE FROM fornecedores WHERE id_fornecedor = :id');
                    $stmt->execute(['id' => $id]);
                    $mensagem = 'Fornecedor excluído.';
                } catch (PDOException $e) {
                    $mensagem   = 'Não é possível excluir: fornecedor possui produtos vinculados.';
                    $tipoAlerta = 'danger';
                }
                break;

            default:
                $mensagem   = 'Ação inválida.';
                $tipoAlerta = 'warning';
        }
    }

    $stmt = $pdo->query('SELECT id_fornecedor, nome, telefone, email FROM fornecedores ORDER BY nome');
    while ($row = $stmt->fetch()) {
        $fornecedores[] = $row;
    }
} catch (PDOException $e) {
    $mensagem   = 'Erro ao acessar fornecedores.';
    $tipoAlerta = 'danger';
}

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/menu.php';
?>

<h1 class="mb-4"><i class="bi bi-truck me-2"></i>Fornecedores</h1>

<?php if ($mensagem): ?>
    <div class="alert alert-<?= e($tipoAlerta) ?> alert-dismissible fade show">
        <?= e($mensagem) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-end mb-3">
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNovoFornecedor">
        <i class="bi bi-plus-lg me-1"></i> Novo Fornecedor
    </button>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header">Fornecedores Cadastrados</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Nome</th>
                        <th>Telefone</th>
                        <th>E-mail</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fornecedores)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Nenhum fornecedor cadastrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($fornecedores as $forn): ?>
                            <tr>
                                <td><?= (int) $forn['id_fornecedor'] ?></td>
                                <td><?= e($forn['nome']) ?></td>
                                <td><?= e($forn['telefone'] ?? '—') ?></td>
                                <td><?= e($forn['email'] ?? '—') ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditar<?= (int) $forn['id_fornecedor'] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" class="d-inline"
                                          onsubmit="return confirm('Excluir este fornecedor?')">
                                        <input type="hidden" name="acao" value="excluir">
                                        <input type="hidden" name="id_fornecedor" value="<?= (int) $forn['id_fornecedor'] ?>">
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

<div class="modal fade" id="modalNovoFornecedor" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <input type="hidden" name="acao" value="criar">
                <div class="modal-header">
                    <h5 class="modal-title">Novo Fornecedor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome</label>
                        <input type="text" name="nome" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telefone</label>
                        <input type="text" name="telefone" class="form-control" placeholder="(00) 0000-0000">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">E-mail</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Cadastrar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php foreach ($fornecedores as $forn): ?>
    <div class="modal fade" id="modalEditar<?= (int) $forn['id_fornecedor'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <input type="hidden" name="acao" value="editar">
                    <input type="hidden" name="id_fornecedor" value="<?= (int) $forn['id_fornecedor'] ?>">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar Fornecedor</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nome</label>
                            <input type="text" name="nome" class="form-control"
                                   value="<?= e($forn['nome']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Telefone</label>
                            <input type="text" name="telefone" class="form-control"
                                   value="<?= e($forn['telefone'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">E-mail</label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= e($forn['email'] ?? '') ?>">
                        </div>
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
