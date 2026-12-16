<?php
require_once __DIR__ . '/_cabecalho.php';
iniciarSessao();
require_once __DIR__ . '/../src/Fiado.php';

exigirLogin();

$fiado = new Fiado();
$clientes = $fiado->clientesComSaldo();
$clienteSelecionado = isset($_GET['cliente_id']) ? (int) $_GET['cliente_id'] : 0;
$tipoSelecionado = ($_GET['tipo'] ?? 'compra') === 'pagamento' ? 'pagamento' : 'compra';
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    conferirCsrf();
    $clienteId = (int) texto($_POST['cliente_id'] ?? '');
    $tipo = texto($_POST['tipo'] ?? '');
    $descricao = trim(texto($_POST['descricao'] ?? ''));
    $valor = lerValor(texto($_POST['valor'] ?? ''));
    $vencimento = trim(texto($_POST['vencimento'] ?? '')) ?: null;
    $clienteSelecionado = $clienteId;
    $tipoSelecionado = $tipo === 'pagamento' ? 'pagamento' : 'compra';

    if ($descricao === '') {
        $erros[] = 'Descreva o lançamento (ex.: feira do mês, pagamento em dinheiro).';
    } elseif (mb_strlen($descricao) > 200) {
        $erros[] = 'A descrição pode ter no máximo 200 caracteres.';
    }
    if ($valor === null || $valor > 99999999.99) {
        $erros[] = 'Informe um valor válido em reais e centavos (ex.: 85,50).';
    }
    if ($vencimento !== null) {
        $data = DateTime::createFromFormat('Y-m-d', $vencimento);
        if (!$data || $data->format('Y-m-d') !== $vencimento) {
            $erros[] = 'Informe uma data de vencimento válida.';
        }
    }
    if ($tipo === 'compra' && $vencimento === null) {
        // Sem vencimento informado, assume 30 dias — o prazo comum da caderneta.
        $vencimento = (new DateTime('+30 days'))->format('Y-m-d');
    }

    if (!$erros) {
        try {
            $fiado->lancar($clienteId, $tipo, $descricao, $valor, $vencimento);
            recado($tipo === 'compra' ? 'Compra lançada no fiado.' : 'Pagamento registrado.');
            header('Location: extrato.php?id=' . $clienteId);
            exit;
        } catch (InvalidArgumentException $ex) {
            $erros[] = $ex->getMessage();
        }
    }
}

cabecalho('Novo lançamento');
?>
<h1>Novo lançamento</h1>

<?php foreach ($erros as $erro): ?>
    <p class="erro"><?= e($erro) ?></p>
<?php endforeach; ?>

<?php if (!$clientes): ?>
    <p>Cadastre um cliente primeiro.</p>
    <a class="botao principal" href="cliente_form.php">Novo cliente</a>
<?php else: ?>
<form class="cartao formulario" method="post">
    <?= campoCsrf() ?>
    <label>Cliente *
        <select name="cliente_id" required>
            <option value="">Selecione...</option>
            <?php foreach ($clientes as $c): ?>
                <option value="<?= (int) $c['id'] ?>"
                    <?= $clienteSelecionado === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['nome']) ?> — deve <?= reais((float) $c['saldo']) ?>
                    de <?= reais((float) $c['limite_credito']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Tipo *
        <select name="tipo" id="tipo">
            <option value="compra" <?= $tipoSelecionado === 'compra' ? 'selected' : '' ?>>Compra no fiado</option>
            <option value="pagamento" <?= $tipoSelecionado === 'pagamento' ? 'selected' : '' ?>>Pagamento</option>
        </select>
    </label>
    <label>Descrição *
        <input type="text" name="descricao" required maxlength="200"
               placeholder="Ex.: feira do mês, gás 13kg, pagamento em Pix">
    </label>
    <label>Valor (R$) *
        <input type="text" name="valor" required inputmode="decimal" placeholder="Ex.: 85,50">
    </label>
    <label id="campo-vencimento">Vencimento (só para compra)
        <input type="date" name="vencimento">
        <small>Se deixar em branco, uso 30 dias.</small>
    </label>
    <button class="botao principal" type="submit">Lançar</button>
    <a class="botao" href="clientes.php">Cancelar</a>
</form>
<script>
// Esconde o vencimento quando é pagamento, para não confundir.
var tipo = document.getElementById('tipo');
var campo = document.getElementById('campo-vencimento');
function ajustar() { campo.style.display = tipo.value === 'compra' ? '' : 'none'; }
tipo.addEventListener('change', ajustar);
ajustar();
</script>
<?php endif; ?>
<?php rodape(); ?>
