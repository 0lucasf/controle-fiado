# Controle de Fiado (caderneta digital)

Muito mercadinho aqui do interior ainda anota o fiado numa caderneta de papel.
Funciona, até a caderneta sumir, molhar ou ninguém entender a letra — aí vira
discussão com o cliente sobre quanto ele deve.

Fiz esse sistema para ser a caderneta no computador: cada cliente tem limite
de crédito, cada compra e pagamento fica lançado com data e descrição, e o
saldo é calculado na hora. Quem está com conta vencida aparece logo na página
inicial, para cobrar primeiro quem está atrasado.

## O que dá para fazer

- Cadastrar cliente com telefone, endereço e **limite de crédito**
- Lançar compra no fiado com vencimento (se não informar, assume 30 dias)
- Registrar pagamento (dinheiro, Pix, o que for — vai na descrição)
- **Compra acima do limite é bloqueada**, com a conta mostrada na tela
- **Pagamento maior que a dívida também é bloqueado**
- Extrato por cliente, com o saldo depois de cada lançamento
- Página inicial com total a receber, quantos estão devendo e a lista de
  contas vencidas
- Busca de cliente por nome ou telefone
- Aviso de "perto do limite" quando o cliente já usou 80% do crédito

## Tecnologias

- PHP 8 orientado a objetos, sem framework
- MySQL com PDO e prepared statements
- HTML e CSS; um JavaScriptzinho só para esconder o campo de vencimento
  quando o lançamento é pagamento

## Como rodar

Precisa de PHP 8+ e MySQL/MariaDB (XAMPP também serve).

```bash
# criar o banco, as tabelas e os exemplos
mysql -u root -p < database.sql

# configurar a conexão
cp config.example.php config.php
# edite o config.php com seu usuário e senha do MySQL

# subir o servidor
php -S localhost:8002 -t public
```

Acesse <http://localhost:8002> e entre com o usuário de exemplo:

- **E-mail:** `dono@exemplo.com`
- **Senha:** `fiado123`

Os clientes e lançamentos que vêm no `database.sql` são fictícios, só para
você ver o sistema funcionando — inclusive um cliente com conta vencida e
outro já quitado.

## Estrutura

```
controle-fiado/
├── src/
│   ├── conexao.php   # conexão com o banco e funções de apoio
│   └── Fiado.php     # saldo, limite, vencidos — as regras da caderneta
├── public/
│   ├── index.php         # resumo e contas vencidas
│   ├── clientes.php      # lista com saldo de cada um
│   ├── cliente_form.php  # cadastro e edição
│   ├── extrato.php       # extrato do cliente
│   ├── lancar.php        # nova compra ou pagamento
│   ├── login.php / sair.php
│   └── assets/estilo.css
├── config.example.php
└── database.sql
```

## O que aprendi

- O saldo não fica gravado numa coluna: ele é a soma dos lançamentos
  (compras menos pagamentos). Assim nunca dessincroniza do extrato.
- Regra de negócio tem que estar no servidor. Não adianta só esconder o
  botão: se a compra passa do limite, o sistema recusa e explica o porquê.
- Consulta com `SUM(CASE WHEN ...)` resolve saldo de todo mundo de uma vez,
  sem ficar fazendo uma consulta por cliente.
- Dinheiro se guarda em `DECIMAL`, nunca em float.

## Limitações

- Um usuário só (o dono da loja); sem funcionário com permissão separada.
- Não manda cobrança automática por WhatsApp — o telefone fica na tela para
  o dono chamar.
- Não gera recibo para imprimir, por enquanto.

Projeto de estudo e portfólio, feito a partir de um problema real da região,
mas ainda não está em uso em nenhuma loja.
