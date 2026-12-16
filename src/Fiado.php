<?php

require_once __DIR__ . '/conexao.php';

/**
 * Regras da caderneta: saldo, limite de crédito e vencimento.
 */
class Fiado
{
    private PDO $db;

    public function __construct()
    {
        $this->db = conectar();
    }

    /** Clientes com saldo devedor calculado, maior dívida primeiro. */
    public function clientesComSaldo(string $busca = ''): array
    {
        $sql = "SELECT c.*,
                       COALESCE(SUM(CASE WHEN l.tipo = 'compra' THEN l.valor
                                         WHEN l.tipo = 'pagamento' THEN -l.valor
                                         ELSE 0 END), 0) AS saldo,
                       MIN(CASE WHEN l.tipo = 'compra' THEN l.vencimento END) AS proximo_vencimento
                  FROM clientes c
                  LEFT JOIN lancamentos l ON l.cliente_id = c.id";
        $params = [];
        if ($busca !== '') {
            $sql .= ' WHERE c.nome LIKE :busca OR c.telefone LIKE :busca_tel';
            $params = ['busca' => "%$busca%", 'busca_tel' => "%$busca%"];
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
        $cliente = $this->cliente($clienteId);
        if (!$cliente) {
            throw new InvalidArgumentException('Cliente não encontrado.');
        }
        if ($valor <= 0) {
            throw new InvalidArgumentException('O valor precisa ser maior que zero.');
        }

        $saldoAtual = $this->saldo($clienteId);

        if ($tipo === 'compra') {
            $limite = (float) $cliente['limite_credito'];
            if ($saldoAtual + $valor > $limite) {
                throw new InvalidArgumentException(
                    'Compra acima do limite: saldo atual de ' . reais($saldoAtual) .
                    ' + ' . reais($valor) . ' passa do limite de ' . reais($limite) . '.'
                );
            }
        } elseif ($tipo === 'pagamento') {
            if ($valor > $saldoAtual) {
                throw new InvalidArgumentException(
                    'Pagamento maior que a dívida: o saldo é de ' . reais($saldoAtual) . '.'
                );
            }
            $vencimento = null;
        } else {
            throw new InvalidArgumentException('Tipo de lançamento inválido.');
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

        // Cliente "vencido": tem compra com vencimento passado e ainda deve.
        $vencidos = $this->db->query(
            "SELECT c.id, c.nome, c.telefone,
                    SUM(CASE WHEN l.tipo = 'compra' THEN l.valor ELSE -l.valor END) AS saldo,
                    MIN(l.vencimento) AS vencimento_mais_antigo
               FROM clientes c
               JOIN lancamentos l ON l.cliente_id = c.id
              GROUP BY c.id
             HAVING saldo > 0
                AND MIN(CASE WHEN l.tipo = 'compra' THEN l.vencimento END) < CURDATE()
              ORDER BY vencimento_mais_antigo ASC"
        )->fetchAll();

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
}
