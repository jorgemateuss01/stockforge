# StockForge

Sistema web de gestão de estoque em PHP, MySQL e Bootstrap.

Cadastro de produtos, categorias e fornecedores, controle de entradas/saídas, pesquisa, relatórios e login.

---

## Requisitos

- XAMPP (Apache + MySQL + PHP 8+)
- Navegador moderno

---

## Instalação

1. Coloque o projeto em `C:\xampp\htdocs\techforge_controleestoque`
2. Inicie Apache e MySQL no XAMPP
3. Importe `database/script.sql` no phpMyAdmin

   Ou pelo terminal:

   ```
   C:\xampp\mysql\bin\mysql -u root < database\script.sql
   ```

4. Se precisar, ajuste `config/conexao.php`:

   | Constante | Padrão     |
   |-----------|------------|
   | DB_HOST   | 127.0.0.1  |
   | DB_PORT   | 3306       |
   | DB_NAME   | stockforge |
   | DB_USER   | root       |
   | DB_PASS   | (vazio)    |

5. Acesse: `http://localhost/techforge_controleestoque/pages/login.php`

**Login de teste:** `admin@stockforge.local` / `admin123`

---

## Usar em estoque.local:8080

**Arquivo hosts** (`C:\Windows\System32\drivers\etc\hosts`):

```
127.0.0.1 estoque.local
```

**Apache** — em `httpd.conf`:

```apache
Listen 8080
```

**VirtualHost** — em `httpd-vhosts.conf`:

```apache
<VirtualHost *:8080>
    ServerName estoque.local
    DocumentRoot "C:/xampp/htdocs/techforge_controleestoque"
    <Directory "C:/xampp/htdocs/techforge_controleestoque">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Reinicie o Apache e acesse: `http://estoque.local:8080/pages/login.php`

---

## MySQL em outra máquina na rede

Por padrão o banco roda no mesmo PC (`127.0.0.1`). Para apontar para um servidor na rede, por exemplo `192.168.1.100`:

```php
define('DB_HOST', '192.168.1.100');
define('DB_PORT', 3306);
```

Fluxo: navegador → Apache (PHP) → MySQL remoto.

---

## Estrutura

```
techforge_controleestoque/
├── index.php
├── config/          conexão e autenticação
├── functions/       lógica de estoque
├── templates/       header, menu, footer
├── pages/           telas do sistema
├── assets/          css e js
└── database/        script.sql e DER.md
```

---

## Banco de dados

Tabelas: `categorias`, `fornecedores`, `produtos`, `movimentacoes`, `produto_fornecedor`, `usuarios`.

Detalhes dos relacionamentos: [database/DER.md](database/DER.md)
