<?php

function calcularValorEstoque(array $produtos): float
{
    $total = 0.0;

    foreach ($produtos as $produto) {
        $total += (float) ($produto['preco'] ?? 0) * (int) ($produto['quantidade'] ?? 0);
    }

    return $total;
}

function calcularLucro(array $produtos): float
{
    $lucro = 0.0;

    foreach ($produtos as $produto) {
        $margem = (float) ($produto['preco'] ?? 0) - (float) ($produto['preco_custo'] ?? 0);
        $lucro += $margem * (int) ($produto['quantidade'] ?? 0);
    }

    return $lucro;
}

function verificarEstoqueMinimo(array $produtos, int $limite = 10): array
{
    $abaixo = [];

    foreach ($produtos as $produto) {
        if ((int) ($produto['quantidade'] ?? 0) < $limite) {
            $abaixo[] = $produto;
        }
    }

    return $abaixo;
}

function buscarProduto(array $produtos, string $termo): array
{
    if (trim($termo) === '') {
        return $produtos;
    }

    $resultado = [];
    $termoLower = mb_strtolower(trim($termo));

    foreach ($produtos as $produto) {
        $nome = mb_strtolower($produto['nome'] ?? '');
        if (strpos($nome, $termoLower) !== false) {
            $resultado[] = $produto;
        }
    }

    return $resultado;
}

function registrarEntrada(PDO $pdo, int $idProduto, int $quantidade): array
{
    $validacao = validarMovimentacao([
        'id_produto'        => $idProduto,
        'tipo_movimentacao' => 'entrada',
        'quantidade'        => $quantidade,
    ], PHP_INT_MAX);

    if (!$validacao['valido']) {
        return ['sucesso' => false, 'mensagem' => $validacao['erro']];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'INSERT INTO movimentacoes (id_produto, tipo_movimentacao, quantidade, data_mov)
             VALUES (:id_produto, :tipo, :quantidade, NOW())'
        );
        $stmt->execute([
            'id_produto'  => $idProduto,
            'tipo'        => 'entrada',
            'quantidade'  => $quantidade,
        ]);

        $stmtUp = $pdo->prepare(
            'UPDATE produtos SET quantidade = quantidade + :qtd WHERE id_produto = :id'
        );
        $stmtUp->execute(['qtd' => $quantidade, 'id' => $idProduto]);

        $pdo->commit();

        return ['sucesso' => true, 'mensagem' => 'Entrada registrada com sucesso.'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['sucesso' => false, 'mensagem' => 'Erro ao registrar entrada.'];
    }
}

function registrarSaida(PDO $pdo, int $idProduto, int $quantidade): array
{
    $stmt = $pdo->prepare('SELECT quantidade FROM produtos WHERE id_produto = :id');
    $stmt->execute(['id' => $idProduto]);
    $produto = $stmt->fetch();

    if (!$produto) {
        return ['sucesso' => false, 'mensagem' => 'Produto não encontrado.'];
    }

    $estoqueAtual = (int) $produto['quantidade'];

    $validacao = validarMovimentacao([
        'id_produto'        => $idProduto,
        'tipo_movimentacao' => 'saida',
        'quantidade'        => $quantidade,
    ], $estoqueAtual);

    if (!$validacao['valido']) {
        return ['sucesso' => false, 'mensagem' => $validacao['erro']];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'INSERT INTO movimentacoes (id_produto, tipo_movimentacao, quantidade, data_mov)
             VALUES (:id_produto, :tipo, :quantidade, NOW())'
        );
        $stmt->execute([
            'id_produto'  => $idProduto,
            'tipo'        => 'saida',
            'quantidade'  => $quantidade,
        ]);

        $stmtUp = $pdo->prepare(
            'UPDATE produtos SET quantidade = quantidade - :qtd WHERE id_produto = :id'
        );
        $stmtUp->execute(['qtd' => $quantidade, 'id' => $idProduto]);

        $pdo->commit();

        return ['sucesso' => true, 'mensagem' => 'Saída registrada com sucesso.'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['sucesso' => false, 'mensagem' => 'Erro ao registrar saída.'];
    }
}

function validarProduto(array $dados, ?PDO $pdo = null, ?int $idExcluir = null): array
{
    if (empty(trim($dados['nome'] ?? ''))) {
        return ['valido' => false, 'erro' => 'Informe o nome do produto.'];
    }

    if (!isset($dados['preco']) || $dados['preco'] === '') {
        return ['valido' => false, 'erro' => 'Informe o preço.'];
    }

    if (!isset($dados['quantidade']) || $dados['quantidade'] === '') {
        return ['valido' => false, 'erro' => 'Informe a quantidade.'];
    }

    if ((float) $dados['preco'] < 0) {
        return ['valido' => false, 'erro' => 'O preço não pode ser negativo.'];
    }

    if ((int) $dados['quantidade'] < 0) {
        return ['valido' => false, 'erro' => 'A quantidade não pode ser negativa.'];
    }

    if (empty($dados['id_categoria'])) {
        return ['valido' => false, 'erro' => 'Selecione uma categoria.'];
    }

    if (empty($dados['id_fornecedor'])) {
        return ['valido' => false, 'erro' => 'Selecione um fornecedor.'];
    }

    if ($pdo !== null) {
        $sql = 'SELECT id_produto FROM produtos WHERE nome = :nome';
        $params = ['nome' => trim($dados['nome'])];

        if ($idExcluir !== null) {
            $sql .= ' AND id_produto != :id';
            $params['id'] = $idExcluir;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ($stmt->fetch()) {
            return ['valido' => false, 'erro' => 'Já existe um produto com este nome.'];
        }
    }

    return ['valido' => true, 'erro' => null];
}

function validarMovimentacao(array $dados, int $estoqueAtual): array
{
    if (empty($dados['id_produto'])) {
        return ['valido' => false, 'erro' => 'Selecione um produto.'];
    }

    if (!isset($dados['quantidade']) || $dados['quantidade'] === '') {
        return ['valido' => false, 'erro' => 'Informe a quantidade.'];
    }

    $qtd = (int) $dados['quantidade'];

    if ($qtd <= 0) {
        return ['valido' => false, 'erro' => 'A quantidade deve ser maior que zero.'];
    }

    $tipo = $dados['tipo_movimentacao'] ?? '';

    switch ($tipo) {
        case 'entrada':
            break;
        case 'saida':
            if ($qtd > $estoqueAtual) {
                return [
                    'valido' => false,
                    'erro'   => 'Quantidade maior que o estoque disponível (' . $estoqueAtual . ' unidades).',
                ];
            }
            break;
        default:
            return ['valido' => false, 'erro' => 'Tipo de movimentação inválido.'];
    }

    return ['valido' => true, 'erro' => null];
}

function carregarProdutos(PDO $pdo): array
{
    $sql = '
        SELECT
            p.id_produto,
            p.nome,
            p.descricao,
            p.preco,
            p.preco_custo,
            p.quantidade,
            p.id_categoria,
            p.id_fornecedor,
            c.nome_categoria,
            f.nome AS nome_fornecedor,
            (SELECT COUNT(*) FROM movimentacoes m WHERE m.id_produto = p.id_produto) AS total_movimentacoes
        FROM produtos p
        INNER JOIN categorias c ON p.id_categoria = c.id_categoria
        INNER JOIN fornecedores f ON p.id_fornecedor = f.id_fornecedor
        ORDER BY p.nome ASC
    ';

    $stmt = $pdo->query($sql);
    $produtos = [];

    while ($row = $stmt->fetch()) {
        $produtos[] = [
            'id_produto'          => (int) $row['id_produto'],
            'nome'                => $row['nome'],
            'descricao'           => $row['descricao'],
            'preco'               => (float) $row['preco'],
            'preco_custo'         => (float) $row['preco_custo'],
            'quantidade'          => (int) $row['quantidade'],
            'id_categoria'        => (int) $row['id_categoria'],
            'id_fornecedor'       => (int) $row['id_fornecedor'],
            'nome_categoria'      => $row['nome_categoria'],
            'nome_fornecedor'     => $row['nome_fornecedor'],
            'total_movimentacoes' => (int) $row['total_movimentacoes'],
        ];
    }

    return $produtos;
}

function filtrarProdutos(array $produtos, array $filtros): array
{
    $resultado = $produtos;

    if (!empty($filtros['termo'])) {
        $resultado = buscarProduto($resultado, $filtros['termo']);
    }

    if (!empty($filtros['id_categoria'])) {
        $idCat = (int) $filtros['id_categoria'];
        $temp  = [];
        foreach ($resultado as $p) {
            if ((int) $p['id_categoria'] === $idCat) {
                $temp[] = $p;
            }
        }
        $resultado = $temp;
    }

    if (!empty($filtros['id_fornecedor'])) {
        $idForn = (int) $filtros['id_fornecedor'];
        $temp   = [];
        foreach ($resultado as $p) {
            if ((int) $p['id_fornecedor'] === $idForn) {
                $temp[] = $p;
            }
        }
        $resultado = $temp;
    }

    if (!empty($filtros['baixo_estoque'])) {
        $resultado = verificarEstoqueMinimo($resultado, 10);
    }

    if (!empty($filtros['preco_alto'])) {
        $temp = [];
        foreach ($resultado as $p) {
            if ((float) $p['preco'] > 100) {
                $temp[] = $p;
            }
        }
        $resultado = $temp;
    }

    if (!empty($filtros['sem_movimentacao'])) {
        $temp = [];
        foreach ($resultado as $p) {
            if ((int) ($p['total_movimentacoes'] ?? 0) === 0) {
                $temp[] = $p;
            }
        }
        $resultado = $temp;
    }

    return $resultado;
}

function formatarMoeda(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

function badgeEstoque(int $quantidade, int $limite = 10): string
{
    if ($quantidade === 0) {
        return 'bg-danger';
    } elseif ($quantidade < $limite) {
        return 'bg-warning text-dark';
    }
    return 'bg-success';
}

function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}
