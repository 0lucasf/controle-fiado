-- Controle de Fiado (caderneta)
-- MySQL 8 / MariaDB 10.4+
-- Importar: mysql -u root -p < database.sql

CREATE DATABASE IF NOT EXISTS controle_fiado
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE controle_fiado;

CREATE TABLE IF NOT EXISTS usuarios (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS clientes (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome           VARCHAR(120) NOT NULL,
    telefone       VARCHAR(20)  NULL,
    endereco       VARCHAR(200) NULL,
    limite_credito DECIMAL(10, 2) NOT NULL DEFAULT 300.00,
    criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- Cada linha é uma compra no fiado ou um pagamento.
-- O saldo do cliente é a soma das compras menos a soma dos pagamentos.
CREATE TABLE IF NOT EXISTS lancamentos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id  INT UNSIGNED NOT NULL,
    tipo        ENUM('compra', 'pagamento') NOT NULL,
    descricao   VARCHAR(200) NOT NULL,
    valor       DECIMAL(10, 2) NOT NULL,
    vencimento  DATE NULL,
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_lanc_cliente
        FOREIGN KEY (cliente_id) REFERENCES clientes (id)
        ON DELETE CASCADE,
    INDEX idx_lanc_cliente (cliente_id),
    INDEX idx_lanc_vencimento (vencimento)
) ENGINE = InnoDB;

-- Usuário de teste: dono@exemplo.com / senha: fiado123
INSERT INTO usuarios (nome, email, senha_hash) VALUES
    ('Dono da loja', 'dono@exemplo.com',
     '$2y$10$w8iSKzRt2h/7sdLpDhOsROpxtVjgr/BYgDtDUGore9RO2fvRUT.ga')
ON DUPLICATE KEY UPDATE nome = VALUES(nome);

-- Clientes e lançamentos de exemplo (nomes fictícios)
INSERT INTO clientes (nome, telefone, endereco, limite_credito) VALUES
    ('Maria do Carmo Silva', '(87) 99911-2233', 'Rua das Flores, 45 - Centro', 500.00),
    ('José Ferreira Santos', '(87) 98822-3344', 'Sítio Boa Vista, zona rural', 800.00),
    ('Ana Lúcia Pereira',    '(87) 99733-4455', 'Av. Principal, 210 - Centro', 300.00),
    ('Roberto Almeida',      '(87) 99644-5566', 'Rua do Comércio, 88', 400.00);

INSERT INTO lancamentos (cliente_id, tipo, descricao, valor, vencimento, criado_em) VALUES
    (1, 'compra',    'Feira do mês (arroz, feijão, óleo, açúcar)', 186.40, DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (1, 'compra',    'Gás de cozinha 13kg',                        115.00, DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (1, 'pagamento', 'Pagamento parcial em dinheiro',              100.00, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (2, 'compra',    'Ração para gado (2 sacos)',                  340.00, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (2, 'compra',    'Material de cerca (arame e grampos)',         92.50, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY)),
    (3, 'compra',    'Produtos de limpeza e higiene',               67.90, DATE_ADD(CURDATE(), INTERVAL 15 DAY), NOW()),
    (4, 'compra',    'Cimento e areia para reforma',               210.00, DATE_ADD(CURDATE(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY)),
    (4, 'pagamento', 'Pagamento total da compra anterior',         210.00, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY));
