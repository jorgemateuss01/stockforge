-- ============================================================
--  StockForge — Script de criação do banco de dados
--  Importar via phpMyAdmin ou terminal MySQL
-- ============================================================

-- 1. Cria e seleciona o banco
CREATE DATABASE IF NOT EXISTS stockforge
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE stockforge;

-- ============================================================
-- 2. Tabelas independentes (sem FK)
-- ============================================================

CREATE TABLE categorias (
    id_categoria   INT AUTO_INCREMENT PRIMARY KEY,
    nome_categoria VARCHAR(100) NOT NULL
);

CREATE TABLE fornecedores (
    id_fornecedor INT AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(100) NOT NULL,
    telefone      VARCHAR(20)  DEFAULT NULL,
    email         VARCHAR(100) DEFAULT NULL
);

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nome       VARCHAR(100) NOT NULL,
    email      VARCHAR(100) NOT NULL UNIQUE,
    senha      VARCHAR(255) NOT NULL
);

-- ============================================================
-- 3. Tabelas que dependem das anteriores
-- ============================================================

CREATE TABLE produtos (
    id_produto    INT AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(100)   NOT NULL UNIQUE,
    descricao     TEXT           DEFAULT NULL,
    preco         DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    preco_custo   DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    quantidade    INT            NOT NULL DEFAULT 0,
    id_categoria  INT            NOT NULL,
    id_fornecedor INT            NOT NULL,

    FOREIGN KEY (id_categoria)  REFERENCES categorias(id_categoria),
    FOREIGN KEY (id_fornecedor) REFERENCES fornecedores(id_fornecedor)
);

CREATE TABLE movimentacoes (
    id_mov             INT AUTO_INCREMENT PRIMARY KEY,
    id_produto         INT         NOT NULL,
    tipo_movimentacao  ENUM('entrada','saida') NOT NULL,
    quantidade         INT         NOT NULL,
    data_mov           DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_produto) REFERENCES produtos(id_produto)
);

-- ============================================================
-- 4. Tabela N:N — produto_fornecedor
--    PK composta garante que a mesma dupla não se repete
-- ============================================================

CREATE TABLE produto_fornecedor (
    id_produto    INT NOT NULL,
    id_fornecedor INT NOT NULL,

    PRIMARY KEY (id_produto, id_fornecedor),

    FOREIGN KEY (id_produto)    REFERENCES produtos(id_produto),
    FOREIGN KEY (id_fornecedor) REFERENCES fornecedores(id_fornecedor)
);

-- ============================================================
-- 5. Dados iniciais
-- ============================================================

-- Usuário admin (senha: admin123)
INSERT INTO usuarios (nome, email, senha) VALUES
('Administrador', 'admin@stockforge.local',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Categorias
INSERT INTO categorias (nome_categoria) VALUES
('Eletrônicos'),
('Ferramentas'),
('Informática'),
('Papelaria'),
('Limpeza');

-- Fornecedores
INSERT INTO fornecedores (nome, telefone, email) VALUES
('TechDistrib Ltda',   '(11) 98000-1111', 'contato@techdistrib.com'),
('Ferragens Sul',      '(41) 97000-2222', 'vendas@ferragenssul.com'),
('InfoSupply',         '(21) 96000-3333', 'info@infosupply.com'),
('PaperMax',           '(31) 95000-4444', 'comercial@papermax.com');

-- Produtos
INSERT INTO produtos (nome, descricao, preco, preco_custo, quantidade, id_categoria, id_fornecedor) VALUES
('Notebook Dell i5',     'Notebook 15" 8GB RAM 256GB SSD',  3200.00, 2500.00,  8, 3, 1),
('Teclado Mecânico',     'Switch Blue, ABNT2',               320.00,  210.00, 15, 3, 1),
('Mouse Sem Fio',        'Receptor USB, 1600 DPI',            89.90,   55.00, 20, 3, 3),
('Parafusadeira 12V',    'Bivolt, 2 baterias inclusas',      450.00,  300.00,  5, 2, 2),
('Jogo de Chaves',       'Combinadas 8 a 24mm, 12 peças',    180.00,  110.00, 12, 2, 2),
('Resma de Papel A4',    '500 folhas, 75g/m²',                28.00,   18.00,  3, 4, 4),
('Caneta Esferográfica', 'Azul, caixa com 50 unidades',       35.00,   20.00, 30, 4, 4),
('Smartphone Samsung',   'Android 14, 128GB',               1800.00, 1400.00,  0, 1, 1),
('Cabo HDMI 2m',         '4K 60Hz',                           45.00,   25.00, 25, 3, 3),
('Detergente Industrial','5 litros, multiuso',                60.00,   38.00,  7, 5, 4);

-- Relacionamentos N:N (produto_fornecedor)
INSERT INTO produto_fornecedor (id_produto, id_fornecedor) VALUES
(1, 1), (1, 3),
(2, 1), (2, 3),
(3, 3),
(4, 2),
(5, 2),
(6, 4),
(7, 4),
(8, 1),
(9, 3),
(10, 4);

-- Movimentações de exemplo
INSERT INTO movimentacoes (id_produto, tipo_movimentacao, quantidade, data_mov) VALUES
(1,  'entrada', 10, '2025-01-10 09:00:00'),
(1,  'saida',    2, '2025-01-15 14:30:00'),
(2,  'entrada', 20, '2025-01-12 10:00:00'),
(2,  'saida',    5, '2025-02-01 11:00:00'),
(3,  'entrada', 25, '2025-01-20 08:00:00'),
(3,  'saida',    5, '2025-02-10 16:00:00'),
(4,  'entrada',  8, '2025-01-05 09:30:00'),
(4,  'saida',    3, '2025-02-20 10:00:00'),
(6,  'entrada', 10, '2025-01-08 08:00:00'),
(6,  'saida',    7, '2025-03-01 09:00:00'),
(8,  'entrada',  5, '2025-01-03 10:00:00'),
(8,  'saida',    5, '2025-02-28 15:00:00'),
(10, 'entrada', 10, '2025-01-15 11:00:00'),
(10, 'saida',    3, '2025-03-05 14:00:00');
