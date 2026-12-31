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
    $email = trim(texto($_POST['email'] ?? ''));
    $senha = texto($_POST['senha'] ?? '');
    $espera = loginBloqueadoSegundos($email);
    if ($espera > 0) {
        http_response_code(429);
        header('Retry-After: ' . $espera);
        $erro = 'Muitas tentativas de login. Aguarde ' . (int) ceil($espera / 60)
            . ' minuto(s) e tente de novo.';
    } elseif (credencialDemoBloqueada($email, $senha)) {
        $erro = 'Esta é a credencial de demonstração e ela só funciona '
            . 'em localhost. Troque a senha no banco para publicar.';
    } else {
        $stmt = conectar()->prepare(
            'SELECT id, nome, senha_hash FROM usuarios WHERE email = :email'
        );
        $stmt->execute(['email' => $email]);
        $usuario = $stmt->fetch();

        $hash = $usuario ? $usuario['senha_hash'] : HASH_DUMMY_LOGIN;
        if ($usuario && password_verify($senha, $hash)) {
            registrarSucessoLogin($email);
            session_regenerate_id(true);
            unset($_SESSION['csrf']); // token novo depois do login
            $_SESSION['usuario'] = ['id' => (int) $usuario['id'], 'nome' => $usuario['nome']];
            header('Location: index.php');
            exit;
        }
        registrarFalhaLogin($email);
        $erro = 'E-mail ou senha incorretos.';
    }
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
