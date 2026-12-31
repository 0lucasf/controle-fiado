<?php
/**
 * Testes funcionais, de concorrência e de precisão contra um
 * MariaDB/MySQL real e descartável, com database.sql importado.
 *
 * Uso:
 *   TEST_DSN='mysql:host=127.0.0.1;dbname=controle_fiado;charset=utf8mb4' \
 *   TEST_USER=root TEST_PASS=root php tests/integracao.php
 *
 * Cliente fictício com nome TESTE-*; apaga tudo no fim.
 */
require __DIR__ . '/../src/Fiado.php';

function conectarTeste(): PDO
{
    $dsn = getenv('TEST_DSN') ?: '';
    if ($dsn === '') {
        fwrite(STDERR, "Defina TEST_DSN (banco descartável com database.sql importado).\n");
        exit(2);
    }
    return new PDO($dsn, getenv('TEST_USER') ?: 'root', getenv('TEST_PASS') ?: '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

// Trabalhador: compra disputada entre dois processos.
// worker <cliente_id> <valor>
if (($argv[1] ?? '') === 'worker') {
    try {
        (new Fiado(conectarTeste()))->lancar(
            (int) $argv[2], 'compra', 'TESTE simultânea', (float) $argv[3], null
        );
        echo "OK\n";
    } catch (Throwable $e) {
        echo 'ERRO: ' . $e->getMessage() . "\n";
    }
    exit(0);
}

$falhas = 0;
$total = 0;
function caso(string $nome, bool $ok): void
{
    global $falhas, $total;
    $total++;
    if (!$ok) {
        $falhas++;
    }
    echo ($ok ? 'ok   ' : 'FALHA') . " - $nome\n";
}

// --- Precisão monetária na leitura do formulário ----------------------
caso('valor "1.234,56" lê 1234.56', lerValor('1.234,56') === 1234.56);
caso('valor malformado "1.2.3,45" é recusado (antes virava 123.45)',
    lerValor('1.2.3,45') === null);
caso('valor malformado "12.34,56" é recusado', lerValor('12.34,56') === null);
caso('três casas, negativo e vazio são recusados',
    lerValor('1,234') === null && lerValor('-5,00') === null && lerValor('') === null);

$db = conectarTeste();
$fiado = new Fiado($db);

try {
    caso('usuário de exemplo entra com a senha documentada', (function () use ($db) {
        $hash = $db->query("SELECT senha_hash FROM usuarios WHERE email = 'dono@exemplo.com'")->fetchColumn();
        return $hash && password_verify('fiado123', $hash)
            && !password_verify('errada', $hash);
    })());

    $db->exec("DELETE FROM clientes WHERE nome LIKE 'TESTE-%'");
    $id = $fiado->cadastrarCliente([
        'nome' => 'TESTE-Cliente', 'telefone' => null,
        'endereco' => null, 'limite_credito' => 100.00,
    ]);

    $fiado->lancar($id, 'compra', 'TESTE feira', 60.00, date('Y-m-d', strtotime('-1 day')));
    caso('compra dentro do limite entra e o saldo soma',
        $fiado->saldo($id) === 60.00);

    $recusou = function (callable $fn): bool {
        try {
            $fn();
            return false;
        } catch (InvalidArgumentException) {
            return true;
        }
    };
    caso('compra acima do limite é recusada sem gravar (rollback)',
        $recusou(fn () => $fiado->lancar($id, 'compra', 'TESTE acima', 40.01, null))
        && $fiado->saldo($id) === 60.00
        && count($fiado->extrato($id)) === 1);
    caso('compra exatamente no limite é aceita', (function () use ($fiado, $id) {
        $fiado->lancar($id, 'compra', 'TESTE até o limite', 40.00, null);
        return $fiado->saldo($id) === 100.00;
    })());
    caso('pagamento maior que a dívida é recusado',
        $recusou(fn () => $fiado->lancar($id, 'pagamento', 'TESTE demais', 100.01, null)));
    caso('valor zero/negativo e tipo inválido são recusados',
        $recusou(fn () => $fiado->lancar($id, 'compra', 'TESTE zero', 0.00, null))
        && $recusou(fn () => $fiado->lancar($id, 'ajuste', 'TESTE tipo', 1.00, null)));

    // Centavos exatos: 100,00 - 33,33 - 33,33 - 33,34 = 0,00.
    $fiado->lancar($id, 'pagamento', 'TESTE parte 1', 33.33, null);
    $fiado->lancar($id, 'pagamento', 'TESTE parte 2', 33.33, null);
    $fiado->lancar($id, 'pagamento', 'TESTE parte 3', 33.34, null);
    caso('pagamentos em centavos quitam exatamente (saldo 0.00)',
        $fiado->saldo($id) === 0.00);

    // Vencido: compra antiga vencida quitada não aparece; a nova, sim.
    $fiado->lancar($id, 'compra', 'TESTE vencida nova', 10.00,
        date('Y-m-d', strtotime('-2 days')));
    $vencidos = array_column($fiado->resumo()['vencidos'], 'id');
    caso('cliente com compra vencida em aberto aparece nos vencidos',
        in_array($id, array_map('intval', $vencidos), true));
    $fiado->lancar($id, 'pagamento', 'TESTE quita vencida', 10.00, null);
    $vencidos = array_column($fiado->resumo()['vencidos'], 'id');
    caso('depois de quitar, some dos vencidos',
        !in_array($id, array_map('intval', $vencidos), true));

    caso('CHECK do banco recusa lançamento de valor zero/negativo', (function () use ($db, $id) {
        try {
            $db->prepare(
                "INSERT INTO lancamentos (cliente_id, tipo, descricao, valor)
                 VALUES (?, 'compra', 'TESTE direto', 0)"
            )->execute([$id]);
            return false;
        } catch (PDOException) {
            return true;
        }
    })());

    // --- Concorrência: duas compras de 60 disputando limite 100 -------
    $processos = [];
    for ($i = 0; $i < 2; $i++) {
        $proc = proc_open(
            [PHP_BINARY, __FILE__, 'worker', (string) $id, '60'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        $processos[] = [$proc, $pipes];
    }
    $saidas = [];
    foreach ($processos as [$proc, $pipes]) {
        $saidas[] = trim(stream_get_contents($pipes[1]));
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($proc);
    }
    caso('duas compras simultâneas de 60 com limite 100: só uma passa',
        count(array_filter($saidas, fn ($s) => $s === 'OK')) === 1
        && $fiado->saldo($id) === 60.00);
} finally {
    $db->exec("DELETE FROM clientes WHERE nome LIKE 'TESTE-%'");
}

echo "\n$total casos, $falhas falha(s)\n";
exit($falhas === 0 ? 0 : 1);
