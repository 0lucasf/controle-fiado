<?php
require_once __DIR__ . '/_cabecalho.php';
iniciarSessao();
require_once __DIR__ . '/../src/Fiado.php';

exigirLogin();

$busca = trim(texto($_GET['busca'] ?? ''));
$clientes = (new Fiado())->clientesComSaldo($busca);

cabecalho('Clientes');
?>
<div class="titulo-linha">
    <h1>Clientes</h1>
    <a class="botao principal" href="cliente_form.php">Novo cliente</a>
</div>

<form class="busca" method="get">
    <input type="search" name="busca" placeholder="Buscar por nome ou telefone..."
           value="<?= e($busca) ?>">
    <button class="botao" type="submit">Buscar</button>
</form>

<section class="cartao">
<?php if (!$clientes): ?>
    <p>Nenhum cliente encontrado.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Cliente</th><th>Telefone</th><th>Saldo devedor</th><th>Limite</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($clientes as $c): ?>
            <?php
            $saldo = (float) $c['saldo'];
            $limite = (float) $c['limite_credito'];
            $pertoDoLimite = $limite > 0 && $saldo >= $limite * 0.8;
            ?>
            <tr>
                <td><?= e($c['nome']) ?></td>
                <td><?= e($c['telefone'] ?? '-') ?></td>
                <td>
                    <?php if ($saldo > 0): ?>
                        <strong class="<?= $pertoDoLimite ? 'vencido' : '' ?>"><?= reais($saldo) ?></strong>
                        <?php if ($pertoDoLimite): ?><span class="etiqueta">perto do limite</span><?php endif; ?>
                    <?php else: ?>
                        <span class="quitado">quitado</span>
                    <?php endif; ?>
                </td>
                <td><?= reais($limite) ?></td>
                <td class="acoes">
                    <a href="extrato.php?id=<?= (int) $c['id'] ?>">Extrato</a>
                    <a href="lancar.php?cliente_id=<?= (int) $c['id'] ?>">Lançar</a>
                    <a href="cliente_form.php?id=<?= (int) $c['id'] ?>">Editar</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</section>
<?php rodape(); ?>
