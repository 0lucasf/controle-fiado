<?php
session_start();
require_once __DIR__ . '/../src/conexao.php';

if (!empty($_SESSION['usuario'])) {
    header('Location: index.php');
    exit;
}

$erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    conferirCsrf();
    $stmt = conectar()->prepare(
        'SELECT id, nome, senha_hash FROM usuarios WHERE email = :email'
    );
    $stmt->execute(['email' => trim($_POST['email'] ?? '')]);
    $usuario = $stmt->fetch();

    if ($usuario && password_verify($_POST['senha'] ?? '', $usuario['senha_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = ['id' => (int) $usuario['id'], 'nome' => $usuario['nome']];
        header('Location: index.php');
        exit;
    }
    $erro = 'E-mail ou senha incorretos.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar · Controle de Fiado</title>
    <link rel="stylesheet" href="assets/estilo.css">
</head>
<body>
<main class="caixa-login">
    <form method="post" class="cartao">
        <h1>Caderneta de Fiado</h1>
        <?php if ($erro): ?><p class="erro"><?= e($erro) ?></p><?php endif; ?>
        <?= campoCsrf() ?>
        <label>E-mail
            <input type="email" name="email" required autofocus
                   value="<?= e($_POST['email'] ?? '') ?>">
        </label>
        <label>Senha
            <input type="password" name="senha" required>
        </label>
        <button class="botao principal largo" type="submit">Entrar</button>
    </form>
</main>
</body>
</html>
