<?php
session_start();
require_once __DIR__ . '/_cabecalho.php';
require_once __DIR__ . '/../src/Fiado.php';

exigirLogin();

$fiado = new Fiado();
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$cliente = $id ? $fiado->cliente($id) : null;

if ($id && !$cliente) {
    recado('Cliente não encontrado.');
    header('Location: clientes.php');
    exit;
}

$erros = [];
$valores = [
    'nome'           => $cliente['nome'] ?? '',
    'telefone'       => $cliente['telefone'] ?? '',
    'endereco'       => $cliente['endereco'] ?? '',
    'limite_credito' => $cliente['limite_credito'] ?? '300,00',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    conferirCsrf();
    $valores['nome'] = trim($_POST['nome'] ?? '');
    $valores['telefone'] = trim($_POST['telefone'] ?? '');
    $valores['endereco'] = trim($_POST['endereco'] ?? '');
    $limiteRaw = str_replace(['.', ','], ['', '.'], trim($_POST['limite_credito'] ?? ''));
    $valores['limite_credito'] = $_POST['limite_credito'] ?? '';

    if ($valores['nome'] === '') {
        $erros[] = 'Informe o nome do cliente.';
    }
    if (!is_numeric($limiteRaw) || (float) $limiteRaw < 0) {
        $erros[] = 'Informe um limite de crédito válido.';
    }

    if (!$erros) {
        $dados = [
            'nome'           => $valores['nome'],
            'telefone'       => $valores['telefone'] ?: null,
            'endereco'       => $valores['endereco'] ?: null,
            'limite_credito' => (float) $limiteRaw,
        ];
        if ($id) {
            $fiado->atualizarCliente($id, $dados);
            recado('Cliente atualizado.');
        } else {
            $fiado->cadastrarCliente($dados);
            recado('Cliente cadastrado.');
        }
        header('Location: clientes.php');
        exit;
    }
}

cabecalho($id ? 'Editar cliente' : 'Novo cliente');
?>
<h1><?= $id ? 'Editar cliente' : 'Novo cliente' ?></h1>

<?php foreach ($erros as $erro): ?>
    <p class="erro"><?= e($erro) ?></p>
<?php endforeach; ?>

<form class="cartao formulario" method="post">
    <?= campoCsrf() ?>
    <label>Nome *
        <input type="text" name="nome" required maxlength="120"
               value="<?= e($valores['nome']) ?>">
    </label>
    <label>Telefone / WhatsApp
        <input type="text" name="telefone" maxlength="20"
               placeholder="(87) 99999-9999"
               value="<?= e($valores['telefone']) ?>">
    </label>
    <label>Endereço
        <input type="text" name="endereco" maxlength="200"
               value="<?= e($valores['endereco']) ?>">
    </label>
    <label>Limite de crédito (R$)
        <input type="text" name="limite_credito" inputmode="decimal"
               value="<?= e((string) $valores['limite_credito']) ?>">
        <small>Compra que passar do limite é bloqueada na hora do lançamento.</small>
    </label>
    <button class="botao principal" type="submit">Salvar</button>
    <a class="botao" href="clientes.php">Cancelar</a>
</form>
<?php rodape(); ?>
