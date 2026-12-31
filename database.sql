-- Garante UTF-8 na importação mesmo se o cliente MySQL/MariaDB
-- estiver com charset padrão latin1 (senão os acentos dos
-- exemplos entram duplicados: "Pão" vira "PÃ£o").
SET NAMES utf8mb4;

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
    criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_cliente_limite CHECK (limite_credito >= 0)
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
    CONSTRAINT ck_lanc_valor CHECK (valor > 0),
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

-- Clientes e lançamentos de exemplo (nomes fictícios).
-- Só entram se ainda não houver clientes: importar de novo não duplica.
INSERT INTO clientes (nome, telefone, endereco, limite_credito)
SELECT * FROM (
    SELECT 'Maria do Carmo Silva', '(87) 99911-2233', 'Rua das Flores, 45 - Centro', 500.00
    UNION ALL SELECT 'José Ferreira Santos', '(87) 98822-3344', 'Sítio Boa Vista, zona rural', 800.00
    UNION ALL SELECT 'Ana Lúcia Pereira',    '(87) 99733-4455', 'Av. Principal, 210 - Centro', 300.00
    UNION ALL SELECT 'Roberto Almeida',      '(87) 99644-5566', 'Rua do Comércio, 88', 400.00
) AS exemplos
WHERE NOT EXISTS (SELECT 1 FROM clientes);

-- Os lançamentos apontam para os clientes pelo nome, para não
-- depender dos ids que o banco gerou.
INSERT INTO lancamentos (cliente_id, tipo, descricao, valor, vencimento, criado_em)
SELECT c.id, e.tipo, e.descricao, e.valor, e.vencimento, e.criado_em
  FROM (
    SELECT 'Maria do Carmo Silva' AS cliente, 'compra' AS tipo,
           'Feira do mês (arroz, feijão, óleo, açúcar)' AS descricao, 186.40 AS valor,
           DATE_ADD(CURDATE(), INTERVAL 10 DAY) AS vencimento,
           DATE_SUB(NOW(), INTERVAL 5 DAY) AS criado_em
    UNION ALL SELECT 'Maria do Carmo Silva', 'compra', 'Gás de cozinha 13kg', 115.00,
           DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)
    UNION ALL SELECT 'Maria do Carmo Silva', 'pagamento', 'Pagamento parcial em dinheiro', 100.00,
           NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)
    UNION ALL SELECT 'José Ferreira Santos', 'compra', 'Ração para gado (2 sacos)', 340.00,
           DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY)
    UNION ALL SELECT 'José Ferreira Santos', 'compra', 'Material de cerca (arame e grampos)', 92.50,
           DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY)
    UNION ALL SELECT 'Ana Lúcia Pereira', 'compra', 'Produtos de limpeza e higiene', 67.90,
           DATE_ADD(CURDATE(), INTERVAL 15 DAY), NOW()
    UNION ALL SELECT 'Roberto Almeida', 'compra', 'Cimento e areia para reforma', 210.00,
           DATE_ADD(CURDATE(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY)
    UNION ALL SELECT 'Roberto Almeida', 'pagamento', 'Pagamento total da compra anterior', 210.00,
           NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)
  ) AS e
  JOIN clientes c ON c.nome = e.cliente
 WHERE NOT EXISTS (SELECT 1 FROM lancamentos);
