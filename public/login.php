<?php
require_once __DIR__ . '/../src/conexao.php';
iniciarSessao();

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
    $stmt->execute(['email' => trim(texto($_POST['email'] ?? ''))]);
    $usuario = $stmt->fetch();

    if ($usuario && password_verify(texto($_POST['senha'] ?? ''), $usuario['senha_hash'])) {
        session_regenerate_id(true);
        unset($_SESSION['csrf']); // token novo depois do login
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
                   value="<?= e(texto($_POST['email'] ?? '')) ?>">
        </label>
        <label>Senha
            <input type="password" name="senha" required>
        </label>
        <button class="botao principal largo" type="submit">Entrar</button>
    </form>
</main>
</body>
</html>
