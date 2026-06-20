<?php

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../functions/estoque.php';

exigirLogin();

$pageTitle   = 'Sobre';
$paginaAtual = 'sobre';

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/menu.php';
?>

<h1 class="mb-4"><i class="bi bi-info-circle me-2"></i>Sobre</h1>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-primary text-white">StockForge</div>
            <div class="card-body">
                <p>Sistema web para controle de estoque: cadastro de produtos, categorias e fornecedores, entradas e saídas, pesquisa e relatórios.</p>
                <ul class="mb-0">
                    <li>PHP + MySQL</li>
                    <li>Interface responsiva com Bootstrap</li>
                    <li>Login com sessão</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-secondary text-white">Banco de dados</div>
            <div class="card-body">
                <p class="small text-muted mb-3">Principais tabelas e como se relacionam:</p>
                <ul class="small mb-0">
                    <li>Produtos pertencem a uma categoria e têm um fornecedor principal</li>
                    <li>Um produto pode ter vários fornecedores cadastrados</li>
                    <li>Cada entrada ou saída fica registrada em movimentações</li>
                    <li>Usuários controlam o acesso ao sistema</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
