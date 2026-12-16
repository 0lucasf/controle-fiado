<?php
require_once __DIR__ . '/../src/conexao.php';

function cabecalho(string $titulo): void
{
    $recado = pegarRecado();
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> · Controle de Fiado</title>
    <link rel="stylesheet" href="assets/estilo.css">
</head>
<body>
<header>
    <a class="marca" href="index.php">Caderneta de Fiado</a>
    <nav>
        <a href="index.php">Resumo</a>
        <a href="clientes.php">Clientes</a>
        <a href="lancar.php">Novo lançamento</a>
        <form method="post" action="sair.php" class="sair-form">
            <?= campoCsrf() ?>
            <button type="submit" class="link-sair">Sair</button>
        </form>
    </nav>
</header>
<main>
    <?php if ($recado): ?>
        <p class="recado"><?= e($recado) ?></p>
    <?php endif; ?>
    <?php
}

function rodape(): void
{
    ?>
</main>
<footer>Controle de fiado da loja — substitui a caderneta de papel.</footer>
</body>
</html>
    <?php
}
