<?php
require_once __DIR__ . '/_cabecalho.php';
iniciarSessao();
require_once __DIR__ . '/../src/Fiado.php';

exigirLogin();

$fiado = new Fiado();
$id = (int) ($_GET['id'] ?? 0);
$cliente = $fiado->cliente($id);

if (!$cliente) {
    http_response_code(404);
    cabecalho('Cliente não encontrado');
    echo '<h1>Cliente não encontrado</h1><p><a href="clientes.php">Voltar</a></p>';
    rodape();
    exit;
}

$lancamentos = $fiado->extrato($id);
$saldo = $fiado->saldo($id);

cabecalho('Extrato de ' . $cliente['nome']);
?>
<p><a href="clientes.php">&larr; Voltar para clientes</a></p>
<h1><?= e($cliente['nome']) ?></h1>
<p>
    <?= e($cliente['telefone'] ?? 'sem telefone') ?>
    <?php if ($cliente['endereco']): ?> · <?= e($cliente['endereco']) ?><?php endif; ?>
</p>

<div class="numeros">
    <div class="cartao numero">
        <strong><?= reais($saldo) ?></strong>
        <span>saldo devedor</span>
    </div>
    <div class="cartao numero">
        <strong><?= reais((float) $cliente['limite_credito']) ?></strong>
        <span>limite de crédito</span>
    </div>
    <div class="cartao numero">
        <strong><?= reais(max(0, (float) $cliente['limite_credito'] - $saldo)) ?></strong>
        <span>ainda pode comprar</span>
    </div>
</div>

<p>
    <a class="botao principal" href="lancar.php?cliente_id=<?= $id ?>&tipo=compra">Nova compra no fiado</a>
    <a class="botao" href="lancar.php?cliente_id=<?= $id ?>&tipo=pagamento">Registrar pagamento</a>
</p>

<section class="cartao">
    <h2>Extrato</h2>
    <?php if (!$lancamentos): ?>
        <p>Nenhum lançamento ainda.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr><th>Data</th><th>Descrição</th><th>Tipo</th><th>Valor</th><th>Vencimento</th><th>Saldo após</th></tr>
        </thead>
        <tbody>
        <?php $acumulado = 0; ?>
        <?php foreach ($lancamentos as $l): ?>
            <?php $acumulado += $l['tipo'] === 'compra' ? (float) $l['valor'] : -(float) $l['valor']; ?>
            <tr>
                <td><?= dataBR($l['criado_em']) ?></td>
                <td><?= e($l['descricao']) ?></td>
                <td><span class="etiqueta <?= e($l['tipo']) ?>"><?= $l['tipo'] === 'compra' ? 'Compra' : 'Pagamento' ?></span></td>
                <td><?= reais((float) $l['valor']) ?></td>
                <td><?= $l['vencimento'] ? dataBR($l['vencimento']) : '-' ?></td>
                <td><strong><?= reais($acumulado) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php rodape(); ?>
