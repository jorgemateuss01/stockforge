-- StockForge | mysql -u root < script.sql

CREATE DATABASE IF NOT EXISTS stockforge
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE stockforge;

-- Remove tabelas na ordem correta (dependências)
DROP TABLE IF EXISTS movimentacoes;
DROP TABLE IF EXISTS produto_fornecedor;
DROP TABLE IF EXISTS produtos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS fornecedores;
DROP TABLE IF EXISTS usuarios;

-- Tabela: categorias
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nome_categoria VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: fornecedores
CREATE TABLE fornecedores (
    id_fornecedor INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    telefone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: produtos (FK categoria + fornecedor principal)
CREATE TABLE produtos (
    id_produto INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL UNIQUE,
    descricao TEXT,
    preco DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    preco_custo DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    quantidade INT NOT NULL DEFAULT 0,
    id_categoria INT NOT NULL,
    id_fornecedor INT NOT NULL,
    CONSTRAINT fk_produtos_categoria
        FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_produtos_fornecedor
        FOREIGN KEY (id_fornecedor) REFERENCES fornecedores(id_fornecedor)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: movimentacoes
CREATE TABLE movimentacoes (
    id_mov INT AUTO_INCREMENT PRIMARY KEY,
    id_produto INT NOT NULL,
    tipo_movimentacao ENUM('entrada', 'saida') NOT NULL,
    quantidade INT NOT NULL,
    data_mov DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_movimentacoes_produto
        FOREIGN KEY (id_produto) REFERENCES produtos(id_produto)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- produto_fornecedor (vários fornecedores por produto)
CREATE TABLE produto_fornecedor (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_produto INT NOT NULL,
    id_fornecedor INT NOT NULL,
    UNIQUE KEY uk_produto_fornecedor (id_produto, id_fornecedor),
    CONSTRAINT fk_pf_produto
        FOREIGN KEY (id_produto) REFERENCES produtos(id_produto)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pf_fornecedor
        FOREIGN KEY (id_fornecedor) REFERENCES fornecedores(id_fornecedor)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: usuarios (login)
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Índices auxiliares
CREATE INDEX idx_produtos_categoria ON produtos(id_categoria);
CREATE INDEX idx_produtos_fornecedor ON produtos(id_fornecedor);
CREATE INDEX idx_movimentacoes_produto ON movimentacoes(id_produto);
CREATE INDEX idx_movimentacoes_tipo ON movimentacoes(tipo_movimentacao);

-- ========== DADOS FICTÍCIOS ==========

INSERT INTO categorias (nome_categoria) VALUES
    ('Eletrônicos'),
    ('Ferramentas'),
    ('Materiais de Escritório'),
    ('Informática');

INSERT INTO fornecedores (nome, telefone, email) VALUES
    ('TechSupply Ltda', '(11) 3456-7890', 'contato@techsupply.com.br'),
    ('Ferramentas Brasil', '(21) 2345-6789', 'vendas@ferramentasbrasil.com.br'),
    ('Papelaria Central', '(31) 9876-5432', 'pedidos@papelariacentral.com.br'),
    ('InfoParts Distribuidora', '(41) 3333-4444', 'comercial@infoparts.com.br');

INSERT INTO produtos (nome, descricao, preco, preco_custo, quantidade, id_categoria, id_fornecedor) VALUES
    ('Mouse USB Logitech', 'Mouse óptico USB 1200 DPI', 45.90, 28.00, 25, 1, 1),
    ('Teclado Mecânico RGB', 'Teclado switch blue, iluminação RGB', 289.00, 180.00, 8, 1, 1),
    ('Monitor 24" Full HD', 'Monitor LED 1920x1080 HDMI', 899.50, 650.00, 5, 1, 4),
    ('Chave de Fenda Phillips', 'Chave nº 2 cabo ergonômico', 18.50, 9.00, 40, 2, 2),
    ('Alicate Universal 8"', 'Alicate aço carbono', 32.00, 18.00, 6, 2, 2),
    ('Resma Papel A4 500fl', 'Papel sulfite 75g branco', 24.90, 15.00, 3, 3, 3),
    ('Caneta Esferográfica Azul', 'Caixa com 50 unidades', 35.00, 20.00, 0, 3, 3),
    ('SSD 480GB SATA', 'SSD interno 480GB leitura 550MB/s', 249.00, 165.00, 12, 4, 4);

-- vínculos produto ↔ fornecedor
INSERT INTO produto_fornecedor (id_produto, id_fornecedor) VALUES
    (1, 1), (1, 4),
    (2, 1), (2, 4),
    (3, 4), (3, 1),
    (4, 2),
    (5, 2),
    (6, 3),
    (7, 3),
    (8, 4), (8, 1);

INSERT INTO movimentacoes (id_produto, tipo_movimentacao, quantidade, data_mov) VALUES
    (1, 'entrada', 30, '2026-05-01 09:00:00'),
    (1, 'saida', 5, '2026-05-10 14:30:00'),
    (2, 'entrada', 15, '2026-05-02 10:15:00'),
    (2, 'saida', 7, '2026-05-15 11:00:00'),
    (3, 'entrada', 8, '2026-05-03 08:45:00'),
    (4, 'entrada', 50, '2026-05-05 16:20:00'),
    (4, 'saida', 10, '2026-05-18 09:30:00'),
    (5, 'saida', 4, '2026-05-20 13:45:00'),
    (6, 'entrada', 20, '2026-05-08 07:00:00'),
    (6, 'saida', 17, '2026-05-22 15:00:00'),
    (8, 'entrada', 15, '2026-05-12 10:00:00'),
    (8, 'saida', 3, '2026-05-23 17:30:00');

-- Usuário admin: senha admin123 (bcrypt)
INSERT INTO usuarios (nome, email, senha) VALUES
    ('Administrador StockForge', 'admin@stockforge.local',
     '$2y$10$6VMBCN23HeKJK.ES90hteuovk5MVSzryopnQBAlrCugMJdwA8Ft/G');
