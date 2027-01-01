# Controle de Fiado (caderneta digital)

[![CI](https://github.com/0lucasf/controle-fiado/actions/workflows/ci.yml/badge.svg)](https://github.com/0lucasf/controle-fiado/actions/workflows/ci.yml)

Muito mercadinho aqui do interior ainda anota o fiado numa caderneta de papel.
Funciona, até a caderneta sumir, molhar ou ninguém entender a letra — aí vira
discussão com o cliente sobre quanto ele deve.

Fiz esse sistema para ser a caderneta no computador: cada cliente tem limite
de crédito, cada compra e pagamento fica lançado com data e descrição, e o
saldo é calculado na hora. Quem está com conta vencida aparece logo na página
inicial, para cobrar primeiro quem está atrasado.


## Telas

Capturas reais do sistema rodando localmente, com os dados fictícios de exemplo do `database.sql`:

![Resumo da caderneta com contas vencidas](docs/screenshots/inicio.png)
![Clientes com saldo e limite de crédito](docs/screenshots/clientes.png)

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

## Modelagem do banco

![Diagrama entidade-relacionamento do controle de fiado: cada lançamento pertence a exatamente um cliente (cliente_id NOT NULL) e um cliente pode ter zero ou muitos lançamentos; usuarios é tabela isolada, só de login. O saldo é calculado dos lançamentos, não é coluna.](docs/diagrams/modelo-de-dados.svg)

[Ampliar diagrama](docs/diagrams/modelo-de-dados.svg)

Leitura do diagrama: a cardinalidade foi conferida no `database.sql` — FK marcada `NULL` é opcional (0..1) e campo sem marca é `NOT NULL`. O quadro inferior separa o que o **banco** garante (FK, `CHECK`, trigger, `ENUM`) do que a **aplicação** garante (regra no PHP). Fonte editável (Mermaid): [docs/diagrams/modelo-de-dados.mmd](docs/diagrams/modelo-de-dados.mmd).

## Regras de negócio e exemplo

- **Saldo não é coluna**: é `SUM(compras) - SUM(pagamentos)` dos
  lançamentos, calculado na consulta — nunca dessincroniza do extrato.
- **Limite de crédito**: compra que passaria do limite é bloqueada com a
  conta na tela. Exemplo: cliente com limite de R$ 500,00 devendo
  R$ 420,00 não consegue comprar R$ 100,00 (iria a R$ 520,00); comprar
  R$ 80,00 passa e usa 100% do limite.
- **Pagamento maior que a dívida também é bloqueado** — a caderneta não
  fica com saldo negativo disfarçado de crédito.
- Compra sem vencimento informado assume 30 dias; conta vencida aparece
  na página inicial, e cliente a partir de 80% do limite ganha o aviso
  de "perto do limite". Dinheiro em `DECIMAL`, nunca float.

## Segurança e erros

- **Login com limite de tentativas:** 10 falhas em 15 minutos para o
  mesmo par conta + IP bloqueiam novas tentativas até a janela passar
  (HTTP 429 com `Retry-After`); acerto limpa o contador e o bloqueio
  não se estende sozinho. O contador fica num arquivo no diretório
  temporário do servidor — em hospedagem com vários servidores, o
  limite vale por servidor.
- **Headers de segurança** em todas as páginas: CSP (`script-src`
  só do próprio site), `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`, `Permissions-Policy` e HSTS quando a requisição
  já é HTTPS (o cookie de sessão também ganha `Secure` em HTTPS).
- **Credencial de demonstração só em localhost:** a conta de exemplo
  do `database.sql` e a senha de banco padrão (vazia ou `masterkey`)
  são recusadas fora de localhost. Para publicar, troque a senha do
  usuário no banco e a do banco no `config.php`; para uma demonstração
  pública consciente, declare `'permitir_credencial_demo' => true`
  no `config.php`.

- Login com `password_verify` sobre hash bcrypt; a senha de exemplo do
  `database.sql` é pública de propósito (dado fictício de estudo) e
  **precisa ser trocada** antes de qualquer uso real.
- Sessão com cookie `httponly`/`samesite=Lax`, regeneração do ID no login
  e token CSRF nos formulários que gravam dados.
- Consultas com prepared statements do PDO e saída escapada com
  `htmlspecialchars` (sem brecha de XSS pelos campos de texto).
- O `config.php` fica fora do Git pelo `.gitignore`. Para uso real, crie
  um usuário MySQL/MariaDB próprio, só com acesso a este banco, em vez de
  usar o `root` — em instalações Debian/Ubuntu o `root` do MariaDB usa
  autenticação pelo socket do sistema e a conexão do PHP com
  `root`/senha vazia é recusada (`Access denied for user 'root'@'localhost'`).
- Validação é feita no servidor; quando uma regra recusa a operação, a
  tela mostra o motivo e mantém o que foi digitado.

## Backup e atualização de um banco existente

O `database.sql` cria tabelas com `IF NOT EXISTS` e os exemplos só entram
se ainda não existirem, então importar de novo não duplica os dados de
exemplo — mas ele **não é ferramenta de migração**: mudança de estrutura
num banco com dados reais deve ser um script de `ALTER TABLE` separado,
testado antes numa cópia.

Backup e restauração com as ferramentas oficiais:

```bash
# usuário numa variável de ambiente temporária; a senha o próprio
# cliente pede no prompt (-p sem valor), sem eco e sem ir para o histórico
read -r -p 'Usuário do MySQL: ' DB_USER
export DB_USER
mysqldump -u "$DB_USER" -p controle_fiado > backup-AAAA-MM-DD.sql
mysql -u "$DB_USER" -p controle_fiado < backup-AAAA-MM-DD.sql   # restaura por cima: confira o banco alvo antes
unset DB_USER
```

Antes de qualquer atualização de estrutura: backup, teste do script numa
cópia restaurada, e só então aplicação no banco em uso.

## Testes

Suíte de integração em `tests/integracao.php` (15 casos), rodada no CI
contra um **MariaDB 10.11 real**: o workflow importa o `database.sql`
duas vezes (reimportar não duplica os exemplos), roda os testes
(funcional, permissões/login de exemplo, precisão monetária,
transação/rollback e concorrência com dois processos disputando o
mesmo registro) e faz backup com `mysqldump` restaurando num banco
novo e comparando as contagens. Também confere a sintaxe PHP
(`php -l`) em PHP 8.2 e 8.3.

Para rodar local, com um banco descartável criado pelo `database.sql`:

```bash
TEST_DSN='mysql:host=127.0.0.1;dbname=controle_fiado;charset=utf8mb4' \
TEST_USER=root TEST_PASS=... php tests/integracao.php
```

Os testes usam dados fictícios com prefixo `TESTE-` e apagam tudo no
fim. Roteiro manual rápido, com os exemplos recém-importados:

1. Entrar com o usuário de exemplo: total a receber e conta vencida.
2. Abrir o extrato de um cliente e conferir o saldo após cada lançamento.
3. Lançar compra acima do limite: bloqueada com a conta mostrada.
4. Registrar pagamento maior que a dívida: bloqueado.

Há ainda a suíte de segurança de login em `tests/seguranca.php`
(19 casos, sem banco): limite de tentativas por conta + IP,
credencial de demonstração só em localhost e senha de banco
padrão recusada fora de localhost e página genérica de erro interno sem vazar detalhe. Ela roda no CI em PHP 8.2 e
8.3 (`php tests/seguranca.php` para rodar local). Somando as
suítes, o projeto tem 34 casos de teste.

## Licença e autoria

Feito por Lucas França como projeto de estudo/portfólio. Licença MIT —
veja o arquivo [LICENSE](LICENSE).
