<?php

require_once __DIR__ . '/conexao.php';

/**
 * Regras da caderneta: saldo, limite de crédito e vencimento.
 */
class Fiado
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? conectar();
    }

    /** Clientes com saldo devedor calculado, maior dívida primeiro. */
    public function clientesComSaldo(string $busca = ''): array
    {
        $sql = "SELECT c.*,
                       COALESCE(SUM(CASE WHEN l.tipo = 'compra' THEN l.valor
                                         WHEN l.tipo = 'pagamento' THEN -l.valor
                                         ELSE 0 END), 0) AS saldo
                  FROM clientes c
                  LEFT JOIN lancamentos l ON l.cliente_id = c.id";
        $params = [];
        if ($busca !== '') {
            $sql .= ' WHERE c.nome LIKE :busca OR c.telefone LIKE :busca_tel';
            $termo = '%' . escaparLike($busca) . '%';
            $params = ['busca' => $termo, 'busca_tel' => $termo];
        }
        $sql .= ' GROUP BY c.id ORDER BY saldo DESC, c.nome';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function cliente(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM clientes WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $cliente = $stmt->fetch();
        return $cliente === false ? null : $cliente;
    }

    public function saldo(int $clienteId): float
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(CASE WHEN tipo = 'compra' THEN valor ELSE -valor END), 0)
               FROM lancamentos WHERE cliente_id = :id"
        );
        $stmt->execute(['id' => $clienteId]);
        return (float) $stmt->fetchColumn();
    }

    public function cadastrarCliente(array $dados): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO clientes (nome, telefone, endereco, limite_credito)
             VALUES (:nome, :telefone, :endereco, :limite_credito)'
        );
        $stmt->execute($dados);
        return (int) $this->db->lastInsertId();
    }

    public function atualizarCliente(int $id, array $dados): void
    {
        $stmt = $this->db->prepare(
            'UPDATE clientes
                SET nome = :nome, telefone = :telefone,
                    endereco = :endereco, limite_credito = :limite_credito
              WHERE id = :id'
        );
        $stmt->execute($dados + ['id' => $id]);
    }

    /**
     * Lança compra ou pagamento, respeitando as regras da loja:
     * - compra não pode passar do limite de crédito do cliente;
     * - pagamento não pode ser maior que o saldo devedor.
     */
    public function lancar(int $clienteId, string $tipo, string $descricao, float $valor, ?string $vencimento): void
    {
        $valor = round($valor, 2);
        if ($valor <= 0) {
            throw new InvalidArgumentException('O valor precisa ser maior que zero.');
        }
        if (!in_array($tipo, ['compra', 'pagamento'], true)) {
            throw new InvalidArgumentException('Tipo de lançamento inválido.');
        }
        if ($tipo === 'pagamento') {
            $vencimento = null;
        }

        // Transação com trava na linha do cliente: dois lançamentos
        // ao mesmo tempo não conseguem furar o limite nem o saldo.
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT * FROM clientes WHERE id = :id FOR UPDATE'
            );
            $stmt->execute(['id' => $clienteId]);
            $cliente = $stmt->fetch();
            if (!$cliente) {
                throw new InvalidArgumentException('Cliente não encontrado.');
            }

            $saldoAtual = round($this->saldo($clienteId), 2);

            if ($tipo === 'compra') {
                $limite = (float) $cliente['limite_credito'];
                if (round($saldoAtual + $valor, 2) > $limite) {
                    throw new InvalidArgumentException(
                        'Compra acima do limite: saldo atual de ' . reais($saldoAtual) .
                        ' + ' . reais($valor) . ' passa do limite de ' . reais($limite) . '.'
                    );
                }
            } elseif ($valor > $saldoAtual) {
                throw new InvalidArgumentException(
                    'Pagamento maior que a dívida: o saldo é de ' . reais($saldoAtual) . '.'
                );
            }

            $stmt = $this->db->prepare(
                'INSERT INTO lancamentos (cliente_id, tipo, descricao, valor, vencimento)
                 VALUES (:cliente_id, :tipo, :descricao, :valor, :vencimento)'
            );
            $stmt->execute([
                'cliente_id' => $clienteId,
                'tipo'       => $tipo,
                'descricao'  => $descricao,
                'valor'      => $valor,
                'vencimento' => $vencimento,
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Extrato do cliente, do lançamento mais antigo ao mais novo. */
    public function extrato(int $clienteId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM lancamentos
              WHERE cliente_id = :id
              ORDER BY criado_em ASC, id ASC'
        );
        $stmt->execute(['id' => $clienteId]);
        return $stmt->fetchAll();
    }

    /** Números da página inicial: total a receber e contas vencidas. */
    public function resumo(): array
    {
        $total = (float) $this->db->query(
            "SELECT COALESCE(SUM(CASE WHEN tipo = 'compra' THEN valor ELSE -valor END), 0)
               FROM lancamentos"
        )->fetchColumn();

        $vencidos = $this->vencidos();

        $clientesDevendo = 0;
        foreach ($this->clientesComSaldo() as $c) {
            if ((float) $c['saldo'] > 0) {
                $clientesDevendo++;
            }
        }

        return [
            'total_receber'    => $total,
            'clientes_devendo' => $clientesDevendo,
            'vencidos'         => $vencidos,
        ];
    }

    /**
     * Clientes com conta vencida, do vencimento mais antigo para o
     * mais novo. O pagamento abate primeiro a compra mais antiga
     * (como na caderneta): quem quitou a compra velha e fez outra
     * nova não aparece como vencido por causa da antiga.
     */
    private function vencidos(): array
    {
        $lancamentos = $this->db->query(
            'SELECT l.cliente_id, l.tipo, l.valor, l.vencimento,
                    c.nome, c.telefone
               FROM lancamentos l
               JOIN clientes c ON c.id = l.cliente_id
              ORDER BY l.cliente_id, l.criado_em ASC, l.id ASC'
        )->fetchAll();

        $porCliente = [];
        foreach ($lancamentos as $l) {
            $porCliente[$l['cliente_id']]['nome'] = $l['nome'];
            $porCliente[$l['cliente_id']]['telefone'] = $l['telefone'];
            $porCliente[$l['cliente_id']]['lancamentos'][] = $l;
        }

        $hoje = date('Y-m-d');
        $vencidos = [];
        foreach ($porCliente as $clienteId => $dados) {
            // Fila das compras ainda não pagas, da mais antiga em diante.
            $comprasAbertas = [];
            $saldo = 0.0;
            foreach ($dados['lancamentos'] as $l) {
                $valor = (float) $l['valor'];
                if ($l['tipo'] === 'compra') {
                    $saldo += $valor;
                    $comprasAbertas[] = ['restante' => $valor, 'vencimento' => $l['vencimento']];
                } else {
                    $saldo -= $valor;
                    $pagamento = $valor;
                    while ($pagamento > 0.004 && $comprasAbertas) {
                        $abate = min($pagamento, $comprasAbertas[0]['restante']);
                        $comprasAbertas[0]['restante'] -= $abate;
                        $pagamento -= $abate;
                        if ($comprasAbertas[0]['restante'] <= 0.004) {
                            array_shift($comprasAbertas);
                        }
                    }
                }
            }
            if ($saldo <= 0.004 || !$comprasAbertas) {
                continue;
            }
            $vencimentoMaisAntigo = $comprasAbertas[0]['vencimento'];
            if ($vencimentoMaisAntigo !== null && $vencimentoMaisAntigo < $hoje) {
                $vencidos[] = [
                    'id' => (int) $clienteId,
                    'nome' => $dados['nome'],
                    'telefone' => $dados['telefone'],
                    'saldo' => round($saldo, 2),
                    'vencimento_mais_antigo' => $vencimentoMaisAntigo,
                ];
            }
        }

        usort($vencidos, fn ($a, $b) => $a['vencimento_mais_antigo'] <=> $b['vencimento_mais_antigo']);
        return $vencidos;
    }
}
