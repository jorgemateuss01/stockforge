# Banco de dados — StockForge

## Tabelas

| Tabela | O que guarda |
|--------|----------------|
| categorias | Tipos de produto (Eletrônicos, Ferramentas, etc.) |
| fornecedores | Empresas fornecedoras |
| produtos | Itens do estoque |
| movimentacoes | Entradas e saídas |
| produto_fornecedor | Quais fornecedores atendem cada produto |
| usuarios | Login do sistema |

## Relacionamentos

**Categoria → Produtos**  
Uma categoria agrupa vários produtos. Cada produto tem uma categoria.

**Fornecedor → Produtos**  
Cada produto tem um fornecedor principal. Além disso, a tabela `produto_fornecedor` permite vincular outros fornecedores ao mesmo produto.

**Produto → Movimentações**  
Cada entrada ou saída fica ligada a um produto.

**Usuários**  
Tabela independente, usada só no login.

## Resumo visual

```
categorias ──< produtos >── fornecedores (principal)
                  │
                  ├──< movimentacoes
                  └──<> produto_fornecedor <> fornecedores
```

## Chaves

- Cada tabela tem `id` auto incremento como chave primária.
- Produtos referenciam categoria e fornecedor; movimentações referenciam produto.
- Em `produto_fornecedor`, o par produto + fornecedor não se repete.
