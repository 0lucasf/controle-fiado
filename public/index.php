<?php
require_once __DIR__ . '/_cabecalho.php';
iniciarSessao();
require_once __DIR__ . '/../src/Fiado.php';

exigirLogin();

$fiado = new Fiado();
$resumo = $fiado->resumo();
$maiores = array_slice(
    array_filter($fiado->clientesComSaldo(), fn ($c) => (float) $c['saldo'] > 0),
    0,
    5
);

cabecalho('Resumo');
?>
<h1>Resumo da caderneta</h1>

<div class="numeros">
    <div class="cartao numero">
        <strong><?= reais($resumo['total_receber']) ?></strong>
        <span>total a receber</span>
    </div>
    <div class="cartao numero">
        <strong><?= $resumo['clientes_devendo'] ?></strong>
        <span>clientes devendo</span>
    </div>
    <div class="cartao numero <?= $resumo['vencidos'] ? 'alerta' : '' ?>">
        <strong><?= count($resumo['vencidos']) ?></strong>
        <span>contas vencidas</span>
    </div>
</div>

<?php if ($resumo['vencidos']): ?>
<section class="cartao">
    <h2>Contas vencidas — cobrar primeiro</h2>
    <table>
        <thead><tr><th>Cliente</th><th>Telefone</th><th>Saldo</th><th>Venceu em</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($resumo['vencidos'] as $v): ?>
            <tr>
                <td><?= e($v['nome']) ?></td>
                <td><?= e($v['telefone'] ?? '-') ?></td>
                <td><strong><?= reais((float) $v['saldo']) ?></strong></td>
                <td class="vencido"><?= dataBR($v['vencimento_mais_antigo']) ?></td>
                <td><a href="extrato.php?id=<?= (int) $v['id'] ?>">Ver extrato</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>

<section class="cartao">
    <h2>Maiores saldos</h2>
    <?php if (!$maiores): ?>
        <p>Ninguém devendo no momento.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Cliente</th><th>Saldo</th><th>Limite</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($maiores as $c): ?>
            <tr>
                <td><?= e($c['nome']) ?></td>
                <td><strong><?= reais((float) $c['saldo']) ?></strong></td>
                <td><?= reais((float) $c['limite_credito']) ?></td>
                <td><a href="extrato.php?id=<?= (int) $c['id'] ?>">Ver extrato</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php rodape(); ?>
