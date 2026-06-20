<?php

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../functions/estoque.php';

if (usuarioLogado()) {
    header('Location: ' . urlBase() . 'pages/dashboard.php');
    exit;
}

$pageTitle = 'Login';
$erro      = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        $erro = 'Preencha e-mail e senha.';
    } else {
        try {
            $pdo  = getConexao();
            $stmt = $pdo->prepare('SELECT id_usuario, nome, senha FROM usuarios WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            $usuario = $stmt->fetch();

            if ($usuario && password_verify($senha, $usuario['senha'])) {
                $_SESSION['id_usuario']   = (int) $usuario['id_usuario'];
                $_SESSION['nome_usuario'] = $usuario['nome'];
                header('Location: ' . urlBase() . 'pages/dashboard.php');
                exit;
            } else {
                $erro = 'E-mail ou senha inválidos.';
            }
        } catch (PDOException $e) {
            $erro = 'Não foi possível conectar ao banco de dados.';
        }
    }
}

require_once __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center align-items-center" style="min-height: 70vh;">
    <div class="col-md-5 col-lg-4">
        <div class="card shadow border-0">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <i class="bi bi-boxes display-4 text-primary"></i>
                    <h2 class="mt-2">StockForge</h2>
                    <p class="text-muted">Gestão de estoque</p>
                </div>

                <?php if ($erro): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= e($erro) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="post" action="">
                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e($_POST['email'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="senha" class="form-label">Senha</label>
                        <input type="password" class="form-control" id="senha" name="senha" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Entrar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
