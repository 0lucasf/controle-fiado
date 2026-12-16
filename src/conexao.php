<?php

function conectar(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $arquivo = __DIR__ . '/../config.php';
    if (!is_file($arquivo)) {
        throw new RuntimeException(
            'config.php não encontrado. Copie config.example.php para config.php.'
        );
    }
    $cfg = require $arquivo;

    $pdo = new PDO(
        "mysql:host={$cfg['host']};dbname={$cfg['banco']};charset=utf8mb4",
        $cfg['usuario'],
        $cfg['senha'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    return $pdo;
}

function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function reais(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

function dataBR(?string $data): string
{
    if (!$data) {
        return '-';
    }
    $d = DateTime::createFromFormat('Y-m-d', substr($data, 0, 10));
    return $d ? $d->format('d/m/Y') : $data;
}

function exigirLogin(): void
{
    if (empty($_SESSION['usuario'])) {
        header('Location: login.php');
        exit;
    }
}

function tokenCsrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(tokenCsrf()) . '">';
}

function conferirCsrf(): void
{
    if (!hash_equals(tokenCsrf(), $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Sessão expirada. Volte e tente de novo.');
    }
}

function recado(string $mensagem): void
{
    $_SESSION['recado'] = $mensagem;
}

function pegarRecado(): ?string
{
    $mensagem = $_SESSION['recado'] ?? null;
    unset($_SESSION['recado']);
    return $mensagem;
}
