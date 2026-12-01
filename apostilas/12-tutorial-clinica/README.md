# Tutorial passo a passo — Clínica médica com PHP e MySQL

A secretária cadastra pacientes e médicos e agenda consultas. O médico abre seus próprios atendimentos e registra anotações. O paciente consulta seus agendamentos e lê as anotações. Os três perfis podem exportar em PDF as consultas que conseguem abrir.

Você vai usar PHP puro, PDO e MySQL para praticar [sessões e autenticação (08)](../08-sessoes-autenticacao/), [relacionamento N–N (09)](../09-relacionamentos-n-n/), [upload de arquivos (10)](../10-upload-arquivos/) e [Composer e Dompdf (11)](../11-composer/).

## Etapas

1. [Criar a pasta do projeto](#1-criar-a-pasta-do-projeto)
2. [Criar e popular o banco](#2-criar-e-popular-o-banco)
3. [Montar o login e o layout](#3-montar-o-login-e-o-layout)
4. [Cadastrar médicos](#4-cadastrar-médicos)
5. [Cadastrar pacientes com foto](#5-cadastrar-pacientes-com-foto)
6. [Agendar e anotar consultas](#6-agendar-e-anotar-consultas)
7. [Exportar consultas em PDF](#7-exportar-consultas-em-pdf)
8. [Testar os três perfis](#8-testar-os-três-perfis)

## 1. Criar a pasta do projeto

Use PHP 8 ou superior com as extensões `pdo_mysql`, `dom` e `mbstring`, MySQL em execução e Composer. [Ambiente do Web 1 no Windows](../../apoio/ambiente-web1-windows/) · [Instalação do Composer no Windows](../11-composer/#3-instalar-o-composer-no-windows)

Abra o **CMD** no local onde guarda seus projetos e execute os comandos abaixo. Em seguida, abra a pasta `clinica-web1` no seu editor.

```bat
mkdir clinica-web1
cd clinica-web1
mkdir banco\fotos
mkdir config
mkdir php\layout
mkdir public\consultas
mkdir public\medicos
mkdir public\pacientes
```

Cada subtítulo com um caminho indica um arquivo dentro de `clinica-web1`. Crie o arquivo no caminho indicado, copie o conteúdo do bloco e salve em UTF-8. Execute os comandos no CMD a partir de `clinica-web1`. Use nomes, fotos e anotações fictícios nos testes.

### `.gitignore`

O Git usa este arquivo para ignorar as dependências instaladas, os dados da conexão local e as fotos recebidas. Salve com o nome `.gitignore`, incluindo o ponto inicial.

```text
/config/conexao.local.php
/storage/
/vendor/
```

## 2. Criar e popular o banco

`usuarios` guarda o login, o hash da senha e o perfil. O ID gerado na conta é usado também no cadastro do médico ou do paciente. A secretária só precisa da conta.

Um paciente pode consultar vários médicos, e cada médico pode atender vários pacientes. A tabela `consultas` faz essa ligação N–N. Cada linha representa um atendimento, com data, hora e anotações próprias. A chave primária é `consultas.id`, pois o mesmo par médico–paciente pode voltar a se encontrar em outras consultas.

### `banco/estrutura.sql`

Crie o banco e suas quatro tabelas.

```sql
CREATE DATABASE IF NOT EXISTS clinica_web1
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE clinica_web1;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    perfil ENUM('secretaria', 'medico', 'paciente') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pacientes (
    id INT UNSIGNED PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    foto_caminho VARCHAR(255) NOT NULL,
    FOREIGN KEY (id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medicos (
    id INT UNSIGNED PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    crm VARCHAR(20) NOT NULL UNIQUE,
    especialidade VARCHAR(100) NOT NULL,
    FOREIGN KEY (id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    medico_id INT UNSIGNED NOT NULL,
    paciente_id INT UNSIGNED NOT NULL,
    data_hora DATETIME NOT NULL,
    anotacoes TEXT NOT NULL,
    FOREIGN KEY (medico_id) REFERENCES medicos(id),
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id)
) ENGINE=InnoDB;
```

No CMD, abra o cliente do MySQL e informe a senha quando ela for solicitada. Se seu MySQL usa outro usuário ou porta, ajuste `-u` e `-P`.

```bat
mysql -h 127.0.0.1 -P 3306 -u root -p --default-character-set=utf8mb4
```

No prompt `mysql>`, execute o arquivo SQL. `SHOW TABLES` deve listar `consultas`, `medicos`, `pacientes` e `usuarios`.

```sql
SOURCE banco/estrutura.sql;
SHOW TABLES;
EXIT;
```

### `config/conexao.php`

Este arquivo abre a conexão PDO. O exemplo usa a porta `3306`, o usuário `root` e a senha `root`.

```php
<?php

$config = ['porta' => 3306, 'usuario' => 'root', 'senha' => 'root'];
$arquivoLocal = __DIR__ . '/conexao.local.php';

if (is_file($arquivoLocal)) {
    $config = require $arquivoLocal;
}

$porta = $config['porta'];
$pdo = new PDO(
    "mysql:host=127.0.0.1;port=$porta;dbname=clinica_web1;charset=utf8mb4",
    $config['usuario'],
    $config['senha'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
```

### `config/conexao.local.php`

Crie este arquivo **se os dados do seu MySQL forem diferentes**. Troque os valores pelos mesmos dados que usou para entrar no cliente MySQL. Uma instalação sem senha usa `''` no campo `senha`.

```php
<?php

return ['porta' => 3306, 'usuario' => 'seu_usuario', 'senha' => 'sua_senha'];
```

### `php/contas.php`

`salvar_conta()` cria o login com `password_hash()` e devolve o ID da conta. Na edição, a senha em branco mantém o hash que já está no banco.

```php
<?php

function login_valido(string $login): bool
{
    return preg_match('/\A[a-zA-Z0-9._-]{1,50}\z/', $login) === 1;
}

function senha_valida(string $senha): bool
{
    return $senha !== '' && strlen($senha) <= 72 && !str_contains($senha, "\0");
}

function salvar_conta(PDO $pdo, ?int $id, string $perfil, string $login, string $senha): int
{
    if ($id === null) {
        $comando = $pdo->prepare('INSERT INTO usuarios (perfil, login, senha_hash) VALUES (?, ?, ?)');
        $comando->execute([$perfil, $login, password_hash($senha, PASSWORD_DEFAULT)]);
        return (int) $pdo->lastInsertId();
    }

    if ($senha === '') {
        $comando = $pdo->prepare('UPDATE usuarios SET login = ? WHERE id = ?');
        $comando->execute([$login, $id]);
    } else {
        $comando = $pdo->prepare('UPDATE usuarios SET login = ?, senha_hash = ? WHERE id = ?');
        $comando->execute([$login, password_hash($senha, PASSWORD_DEFAULT), $id]);
    }
    return $id;
}
```

### `php/fotos.php`

As fotos ficam em `storage/pacientes/`. O PHP cria a pasta e gera um nome para cada arquivo. A função de upload aceita JPG e PNG com até 2 MB e devolve o caminho que vai para o banco.

```php
<?php

function preparar_pasta_fotos(): void
{
    $pasta = __DIR__ . '/../storage/pacientes';
    if (!is_dir($pasta) && !@mkdir($pasta, 0777, true) && !is_dir($pasta)) {
        throw new RuntimeException('Não foi possível criar a pasta de fotos.');
    }
}

function novo_caminho_foto(string $extensao): string
{
    return 'storage/pacientes/' . bin2hex(random_bytes(16)) . '.' . $extensao;
}

function arquivo_foto(string $caminho): string
{
    return __DIR__ . '/../storage/pacientes/' . basename($caminho);
}

function salvar_foto(?array $foto): ?string
{
    if (!$foto || $foto['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($foto['error'] !== UPLOAD_ERR_OK || $foto['size'] > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('Envie uma foto de até 2 MB.');
    }

    $imagem = @getimagesize($foto['tmp_name']);
    $extensao = match ($imagem[2] ?? null) {
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        default => throw new InvalidArgumentException('Escolha uma imagem JPG ou PNG.'),
    };

    preparar_pasta_fotos();
    $caminho = novo_caminho_foto($extensao);
    if (!@move_uploaded_file($foto['tmp_name'], arquivo_foto($caminho))) {
        throw new RuntimeException('Não foi possível guardar a foto.');
    }
    return $caminho;
}

function remover_foto(?string $caminho): void
{
    if ($caminho !== null) {
        $arquivo = arquivo_foto($caminho);
        if (is_file($arquivo) && !@unlink($arquivo)) {
            error_log('Não foi possível remover uma foto do consultório.');
        }
    }
}
```

### Preparar as fotos de demonstração

Escolha dois retratos fictícios em JPG. Salve-os como `banco/fotos/ana.jpg` e `banco/fotos/bruno.jpg`. Você também pode baixar os retratos abaixo e renomeá-los. [Retrato para Ana](../10-upload-arquivos/exemplos/storage/alunos/aluno-01.jpg) · [Retrato para Bruno](../10-upload-arquivos/exemplos/storage/alunos/aluno-02.jpg) · [Origem das imagens](../10-upload-arquivos/exemplos/#origem-das-imagens)

### `banco/popular.php`

A carga cria cinco contas, copia as fotos para `storage/pacientes/` e agenda quatro consultas. Execute-a com as tabelas vazias.

```php
<?php

require __DIR__ . '/../php/contas.php';
require __DIR__ . '/../php/fotos.php';

$senha = 'clinica123';
$fotosCriadas = [];

try {
    require __DIR__ . '/../config/conexao.php';
    if ($pdo->query('SELECT EXISTS(SELECT 1 FROM usuarios)')->fetchColumn()) {
        exit("O banco já contém cadastros. A carga inicial só roda em um banco vazio.\n");
    }

    preparar_pasta_fotos();
    $pdo->beginTransaction();
    salvar_conta($pdo, null, 'secretaria', 'secretaria', $senha);

    $pacientes = [
        ['paciente.ana', 'Ana Lima', '(00) 90000-0001', 'ana.jpg'],
        ['paciente.bruno', 'Bruno Melo', '(00) 90000-0002', 'bruno.jpg'],
    ];
    $inserirPaciente = $pdo->prepare('INSERT INTO pacientes (id, nome, telefone, foto_caminho) VALUES (?, ?, ?, ?)');
    $idsPacientes = [];

    foreach ($pacientes as [$login, $nome, $telefone, $foto]) {
        $caminho = novo_caminho_foto('jpg');
        $fotosCriadas[] = $caminho;
        if (!@copy(__DIR__ . '/fotos/' . $foto, arquivo_foto($caminho))) {
            throw new RuntimeException('Não foi possível copiar as fotos de demonstração.');
        }
        $id = salvar_conta($pdo, null, 'paciente', $login, $senha);
        $inserirPaciente->execute([$id, $nome, $telefone, $caminho]);
        $idsPacientes[$login] = $id;
    }

    $medicos = [
        ['medico.clara', 'Clara Costa', 'CRM-FICT 01', 'Clínica geral'],
        ['medico.paulo', 'Paulo Reis', 'CRM-FICT 02', 'Pediatria'],
    ];
    $inserirMedico = $pdo->prepare('INSERT INTO medicos (id, nome, crm, especialidade) VALUES (?, ?, ?, ?)');
    $idsMedicos = [];

    foreach ($medicos as [$login, $nome, $crm, $especialidade]) {
        $id = salvar_conta($pdo, null, 'medico', $login, $senha);
        $inserirMedico->execute([$id, $nome, $crm, $especialidade]);
        $idsMedicos[$login] = $id;
    }

    $ana = $idsPacientes['paciente.ana'];
    $bruno = $idsPacientes['paciente.bruno'];
    $clara = $idsMedicos['medico.clara'];
    $paulo = $idsMedicos['medico.paulo'];

    $inserirConsulta = $pdo->prepare('INSERT INTO consultas (paciente_id, medico_id, data_hora, anotacoes) VALUES (?, ?, ?, ?)');
    $inserirConsulta->execute([$ana, $clara, '2030-05-13 09:00:00', 'Consulta inicial. Retorno combinado para a semana seguinte.']);
    $inserirConsulta->execute([$ana, $clara, '2030-05-20 09:00:00', '']);
    $inserirConsulta->execute([$ana, $paulo, '2030-05-13 14:00:00', '']);
    $inserirConsulta->execute([$bruno, $clara, '2030-05-13 10:00:00', '']);
    $pdo->commit();

    echo "5 contas, 2 pacientes, 2 médicos e 4 consultas de teste cadastradas.\n";
} catch (Throwable $erro) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($fotosCriadas as $foto) {
        remover_foto($foto);
    }
    fwrite(STDERR, 'Falha na carga inicial: ' . $erro->getMessage() . PHP_EOL);
    exit(1);
}
```

```bat
php banco\popular.php
```

A saída deve mostrar `5 contas, 2 pacientes, 2 médicos e 4 consultas de teste cadastradas.` Entre essas consultas, Ana Lima tem dois atendimentos com Clara Costa, em datas diferentes.

## 3. Montar o login e o layout

Toda página protegida inicia a sessão e carrega a conta pelo ID guardado em `$_SESSION['usuario_id']`. Com a conta carregada, a página verifica o perfil antes de trabalhar com os dados.

### `php/funcoes.php`

`exigir_login()` redireciona quem ainda precisa entrar. `exigir_perfil()` restringe uma página a um perfil específico. `campo_csrf()` coloca no formulário um token da sessão, que `exigir_post()` confere antes de aceitar a operação. `e()` prepara texto para ser exibido como HTML.

```php
<?php

function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirecionar(string $endereco, int $status = 303): void
{
    header('Location: ' . $endereco, true, $status);
    exit;
}

function falhar(int $status, string $mensagem, string $voltar = '/'): void
{
    global $usuarioLogado;

    http_response_code($status);
    $titulo = 'Atenção';
    require __DIR__ . '/layout/cabecalho.php';
    echo '<p role="alert">' . e($mensagem) . '</p>';
    echo '<p><a href="' . e($voltar) . '">Voltar</a></p>';
    require __DIR__ . '/layout/rodape.php';
    exit;
}

function id_recebido(int $origem, string $campo = 'id'): int
{
    $id = filter_input($origem, $campo, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        falhar(400, 'Informe um ID válido.');
    }
    return $id;
}

function texto_post(string $campo): string
{
    return trim((string) filter_input(INPUT_POST, $campo));
}

function texto_valido(string $valor, int $limite): bool
{
    return $valor !== '' && mb_check_encoding($valor, 'UTF-8') && mb_strlen($valor, 'UTF-8') <= $limite;
}

function exigir_login(): array
{
    global $usuarioLogado;

    if (!$usuarioLogado) {
        redirecionar('/login.php', 302);
    }
    return $usuarioLogado;
}

function exigir_perfil(string $perfil): array
{
    $usuario = exigir_login();
    if ($usuario['perfil'] !== $perfil) {
        falhar(403, 'Seu perfil não tem acesso a esta operação.', '/consultas/');
    }
    return $usuario;
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function exigir_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        falhar(405, 'Envie a operação pelo formulário.');
    }
    if (!hash_equals($_SESSION['csrf'], texto_post('csrf'))) {
        falhar(403, 'Abra o formulário novamente e repita a operação.');
    }
}
```

### `php/inicio.php`

Inclua este arquivo no início das páginas para carregar as funções, a conexão e a conta da sessão.

```php
<?php

require __DIR__ . '/funcoes.php';

session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => 1,
    'cookie_samesite' => 'Lax',
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$usuarioLogado = null;

try {
    require __DIR__ . '/../config/conexao.php';
} catch (PDOException $erro) {
    falhar(500, 'Não foi possível conectar ao MySQL. Confira o banco e a conexão.');
}

if (isset($_SESSION['usuario_id'])) {
    $comando = $pdo->prepare('SELECT id, login, perfil FROM usuarios WHERE id = ?');
    $comando->execute([$_SESSION['usuario_id']]);
    $usuarioLogado = $comando->fetch();

    if (!$usuarioLogado) {
        unset($_SESSION['usuario_id']);
    }
}
```

### `php/layout/cabecalho.php`

O cabeçalho carrega o Tailwind pelo CDN e mostra os links de cadastros à secretária. Cada página define `$titulo` antes de incluir o layout. [Tailwind Play CDN](https://tailwindcss.com/docs/installation/play-cdn)

```php
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Clínica médica</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style type="text/tailwindcss">
        @layer base {
            main a { @apply text-teal-800 underline underline-offset-4; }
            label { @apply block font-medium; }
            input:not([type="hidden"]), select, textarea {
                @apply mt-1 block w-full rounded border border-slate-300 bg-white p-2 font-normal;
            }
            main button { @apply cursor-pointer rounded bg-teal-800 px-3 py-2 font-medium text-white; }
            th, td { @apply border-b border-slate-200 px-3 py-2 text-left; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <nav aria-label="Menu principal" class="mx-auto flex max-w-4xl flex-wrap items-center gap-x-5 gap-y-2 px-4 py-4">
            <a class="font-semibold text-teal-900" href="/">Clínica médica</a>
            <?php if ($usuarioLogado): ?>
                <a href="/consultas/">Consultas</a>
                <?php if ($usuarioLogado['perfil'] === 'secretaria'): ?>
                    <a href="/pacientes/">Pacientes</a>
                    <a href="/medicos/">Médicos</a>
                <?php endif; ?>
                <form method="post" action="/sair.php" class="flex items-center gap-3 sm:ml-auto">
                    <?= campo_csrf() ?>
                    <span class="text-sm text-slate-600"><?= e($usuarioLogado['login']) ?></span>
                    <button class="cursor-pointer underline">Sair</button>
                </form>
            <?php endif; ?>
        </nav>
    </header>
    <main class="mx-auto max-w-4xl space-y-5 px-4 py-8">
        <h1 class="text-2xl font-semibold"><?= e($titulo) ?></h1>
```

### `php/layout/rodape.php`

Inclua este arquivo depois do conteúdo de cada tela.

```php
    </main>
</body>
</html>
```

### `public/index.php`

A página inicial encaminha o visitante para a agenda ou para o formulário de login.

```php
<?php

require __DIR__ . '/../php/inicio.php';

redirecionar($usuarioLogado ? '/consultas/' : '/login.php', 302);
```

### `public/login.php`

O formulário envia usuário e senha por POST. `password_verify()` confere a senha com o hash do banco. O ID da conta segue na sessão para as próximas requisições.

```php
<?php

require __DIR__ . '/../php/inicio.php';
require __DIR__ . '/../php/contas.php';

if ($usuarioLogado) {
    redirecionar('/consultas/', 302);
}

$login = '';
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post();
    $login = texto_post('login');
    $senha = (string) filter_input(INPUT_POST, 'senha');

    $comando = $pdo->prepare('SELECT id, senha_hash FROM usuarios WHERE login = ?');
    $comando->execute([$login]);
    $conta = $comando->fetch();

    if ($conta && senha_valida($senha) && password_verify($senha, $conta['senha_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $conta['id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        redirecionar('/consultas/');
    }

    http_response_code(401);
    $erro = 'Usuário ou senha inválidos.';
}

$titulo = 'Entrar';
require __DIR__ . '/../php/layout/cabecalho.php';
?>

<?php if ($erro): ?>
    <p role="alert" class="text-red-800"><?= e($erro) ?></p>
<?php endif; ?>

<form method="post" action="/login.php" class="max-w-sm space-y-4">
    <?= campo_csrf() ?>
    <label>Usuário <input name="login" value="<?= e($login) ?>" autocomplete="username" maxlength="50" required></label>
    <label>Senha <input type="password" name="senha" autocomplete="current-password" required></label>
    <button>Entrar</button>
</form>

<?php require __DIR__ . '/../php/layout/rodape.php'; ?>
```

### `public/sair.php`

O botão **Sair** envia um POST, encerra a sessão e volta ao login.

```php
<?php

require __DIR__ . '/../php/inicio.php';

exigir_login();
exigir_post();

$_SESSION = [];
session_destroy();
redirecionar('/login.php');
```

### `public/consultas/index.php`

Crie uma página provisória para conferir se a sessão funciona. No passo 6, você troca o conteúdo deste arquivo pela lista de consultas.

```php
<?php

require __DIR__ . '/../../php/inicio.php';

$usuario = exigir_login();
$titulo = 'Consultas';
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<p>Sessão iniciada para <?= e($usuario['login']) ?>.</p>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
```

### Conferir a sessão

Abra outro CMD em `clinica-web1` e inicie o servidor. `-t public` define quais arquivos ficam acessíveis pelo navegador. Mantenha esse CMD aberto enquanto cria as próximas telas. Se a porta `8012` estiver ocupada, use outra no comando e nos endereços que abrir.

```bat
php -S localhost:8012 -t public
```

Abra a página inicial. Tente entrar com uma senha incorreta e depois use `secretaria` com a senha `clinica123`. A página provisória deve mostrar `Sessão iniciada para secretaria.` Clique em **Sair** e tente abrir `/consultas/` de novo. O navegador deve voltar ao login. Você vai criar os destinos de **Médicos** e **Pacientes** nas próximas etapas. [Abrir a clínica](http://localhost:8012/)

## 4. Cadastrar médicos

A secretária cadastra o médico e seu login no mesmo formulário. A ação recupera o ID gerado para a conta com `lastInsertId()` e usa esse ID no cadastro do médico. Uma transação confirma as duas gravações juntas.

### `php/medicos.php`

Use a mesma função para buscar o médico nos detalhes e no formulário de edição.

```php
<?php

function buscar_medico(PDO $pdo, int $id, bool $bloquear = false): array
{
    $sql = 'SELECT m.*, u.login FROM medicos m JOIN usuarios u ON u.id = m.id WHERE m.id = ?';
    if ($bloquear) {
        $sql .= ' FOR UPDATE';
    }
    $comando = $pdo->prepare($sql);
    $comando->execute([$id]);
    $medico = $comando->fetch();
    if (!$medico) {
        falhar(404, 'Médico não encontrado.', '/medicos/');
    }
    return $medico;
}
```

### `public/medicos/index.php`

A lista usa `SELECT` e coloca um link de detalhes no nome de cada médico.

```php
<?php

require __DIR__ . '/../../php/inicio.php';

exigir_perfil('secretaria');
$medicos = $pdo->query('SELECT id, nome, crm, especialidade FROM medicos ORDER BY nome')->fetchAll();

$titulo = 'Médicos';
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<p><a href="/medicos/form.php">Cadastrar médico</a></p>

<?php if ($medicos): ?>
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="w-full">
            <thead class="bg-slate-100">
                <tr><th scope="col">Nome</th><th scope="col">CRM</th><th scope="col">Especialidade</th></tr>
            </thead>
            <tbody>
                <?php foreach ($medicos as $medico): ?>
                    <tr>
                        <td><a href="/medicos/detalhes.php?id=<?= e($medico['id']) ?>"><?= e($medico['nome']) ?></a></td>
                        <td><?= e($medico['crm']) ?></td>
                        <td><?= e($medico['especialidade']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p>Nenhum médico cadastrado.</p>
<?php endif; ?>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
```

### `public/medicos/detalhes.php`

Mostre o cadastro e envie o ID por POST quando a secretária escolher excluir.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/medicos.php';

exigir_perfil('secretaria');
$id = id_recebido(INPUT_GET);
$medico = buscar_medico($pdo, $id);

$titulo = $medico['nome'];
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<dl class="space-y-2">
    <div><dt class="font-medium">CRM</dt><dd><?= e($medico['crm']) ?></dd></div>
    <div><dt class="font-medium">Especialidade</dt><dd><?= e($medico['especialidade']) ?></dd></div>
    <div><dt class="font-medium">Usuário</dt><dd><?= e($medico['login']) ?></dd></div>
</dl>

<div class="flex flex-wrap items-center gap-4">
    <a href="/medicos/">Voltar à lista</a>
    <a href="/medicos/form.php?id=<?= e($id) ?>">Editar médico</a>
    <form method="post" action="/medicos/excluir.php">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <button class="bg-red-800">Excluir médico</button>
    </form>
</div>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
```

### `public/medicos/form.php`

Use um só formulário para cadastrar e editar. Em uma edição, o campo oculto carrega o ID e a senha pode ficar em branco.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/medicos.php';

exigir_perfil('secretaria');
$medico = isset($_GET['id']) ? buscar_medico($pdo, id_recebido(INPUT_GET)) : null;
$titulo = $medico ? 'Editar médico' : 'Cadastrar médico';

require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<form method="post" action="/medicos/salvar.php" class="max-w-lg space-y-4">
    <?= campo_csrf() ?>
    <?php if ($medico): ?>
        <input type="hidden" name="id" value="<?= e($medico['id']) ?>">
    <?php endif; ?>
    <label>Nome <input name="nome" value="<?= e($medico['nome'] ?? '') ?>" maxlength="100" required></label>
    <label>CRM <input name="crm" value="<?= e($medico['crm'] ?? '') ?>" maxlength="20" required></label>
    <label>Especialidade <input name="especialidade" value="<?= e($medico['especialidade'] ?? '') ?>" maxlength="100" required></label>
    <label>Usuário <input name="login" value="<?= e($medico['login'] ?? '') ?>" maxlength="50" required></label>
    <label>
        <?= $medico ? 'Nova senha (opcional)' : 'Senha' ?>
        <input type="password" name="senha" autocomplete="new-password" maxlength="72" <?= $medico ? '' : 'required' ?>>
    </label>
    <div class="flex items-center gap-4">
        <button>Salvar</button>
        <a href="/medicos/">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
```

### `public/medicos/salvar.php`

A ação lê os campos recebidos por POST. Sem ID, insere. Com ID, atualiza.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/medicos.php';
require __DIR__ . '/../../php/contas.php';

exigir_perfil('secretaria');
exigir_post();

$id = isset($_POST['id']) ? id_recebido(INPUT_POST) : null;
$nome = texto_post('nome');
$crm = texto_post('crm');
$especialidade = texto_post('especialidade');
$login = texto_post('login');
$senha = (string) filter_input(INPUT_POST, 'senha');
$formulario = $id ? '/medicos/form.php?id=' . $id : '/medicos/form.php';

if (!texto_valido($nome, 100) || !texto_valido($crm, 20) || !texto_valido($especialidade, 100)) {
    falhar(422, 'Preencha o nome, o CRM e a especialidade.', $formulario);
}
if (!login_valido($login)) {
    falhar(422, 'Use letras sem acento, números, ponto, hífen ou sublinhado no usuário.', $formulario);
}
if (($id === null || $senha !== '') && !senha_valida($senha)) {
    falhar(422, 'Informe uma senha de até 72 bytes.', $formulario);
}

$pdo->beginTransaction();

try {
    if ($id !== null) {
        buscar_medico($pdo, $id, true);
    }
    $idConta = salvar_conta($pdo, $id, 'medico', $login, $senha);
    if ($id === null) {
        $comando = $pdo->prepare('INSERT INTO medicos (nome, crm, especialidade, id) VALUES (?, ?, ?, ?)');
    } else {
        $comando = $pdo->prepare('UPDATE medicos SET nome = ?, crm = ?, especialidade = ? WHERE id = ?');
    }
    $comando->execute([$nome, $crm, $especialidade, $idConta]);
    $pdo->commit();
} catch (PDOException $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (($erro->errorInfo[1] ?? null) === 1062) {
        falhar(422, 'Já existe uma conta com esse usuário ou um médico com esse CRM.', $formulario);
    }
    throw $erro;
}

redirecionar('/medicos/detalhes.php?id=' . $idConta);
```

### `public/medicos/excluir.php`

Ao excluir a conta de um médico, o banco exclui também o cadastro ligado a ela. Se houver consultas, o MySQL exige que elas sejam removidas primeiro.

```php
<?php

require __DIR__ . '/../../php/inicio.php';

exigir_perfil('secretaria');
exigir_post();

$id = id_recebido(INPUT_POST);
$comando = $pdo->prepare("DELETE FROM usuarios WHERE id = ? AND perfil = 'medico'");

try {
    $comando->execute([$id]);
} catch (PDOException $erro) {
    if (($erro->errorInfo[1] ?? null) === 1451) {
        falhar(409, 'Exclua as consultas deste médico antes de remover seu cadastro.', '/medicos/detalhes.php?id=' . $id);
    }
    throw $erro;
}

if ($comando->rowCount() === 0) {
    falhar(404, 'Médico não encontrado.', '/medicos/');
}
redirecionar('/medicos/');
```

Entre com `secretaria` e abra **Médicos**. Cadastre um médico fictício, abra seus detalhes, altere a especialidade e exclua esse cadastro de teste.

## 5. Cadastrar pacientes com foto

O cadastro de pacientes segue o fluxo de conta e cadastro do passo anterior. O formulário usa `enctype="multipart/form-data"` para enviar a foto junto aos outros campos. Na ação, o arquivo chega em `$_FILES['foto']`.

### `php/pacientes.php`

Busque pelo ID o cadastro com o caminho da foto e o nome de usuário.

```php
<?php

function buscar_paciente(PDO $pdo, int $id, bool $bloquear = false): array
{
    $sql = 'SELECT p.*, u.login FROM pacientes p JOIN usuarios u ON u.id = p.id WHERE p.id = ?';
    if ($bloquear) {
        $sql .= ' FOR UPDATE';
    }
    $comando = $pdo->prepare($sql);
    $comando->execute([$id]);
    $paciente = $comando->fetch();
    if (!$paciente) {
        falhar(404, 'Paciente não encontrado.', '/pacientes/');
    }
    return $paciente;
}
```

### `public/pacientes/index.php`

Mostre nome e telefone. O nome leva aos detalhes.

```php
<?php

require __DIR__ . '/../../php/inicio.php';

exigir_perfil('secretaria');
$pacientes = $pdo->query('SELECT id, nome, telefone FROM pacientes ORDER BY nome')->fetchAll();

$titulo = 'Pacientes';
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<p><a href="/pacientes/form.php">Cadastrar paciente</a></p>

<?php if ($pacientes): ?>
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="w-full">
            <thead class="bg-slate-100">
                <tr><th scope="col">Nome</th><th scope="col">Telefone</th></tr>
            </thead>
            <tbody>
                <?php foreach ($pacientes as $paciente): ?>
                    <tr>
                        <td><a href="/pacientes/detalhes.php?id=<?= e($paciente['id']) ?>"><?= e($paciente['nome']) ?></a></td>
                        <td><?= e($paciente['telefone']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p>Nenhum paciente cadastrado.</p>
<?php endif; ?>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
```

### `public/pacientes/detalhes.php`

A tag `<img>` usa o endereço de `foto.php` com o ID do paciente.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/pacientes.php';

exigir_perfil('secretaria');
$id = id_recebido(INPUT_GET);
$paciente = buscar_paciente($pdo, $id);

$titulo = $paciente['nome'];
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<img src="/pacientes/foto.php?id=<?= e($id) ?>" alt="Foto de perfil de <?= e($paciente['nome']) ?>"
     width="96" height="96" class="size-24 rounded-lg object-cover">

<dl class="space-y-2">
    <div><dt class="font-medium">Telefone</dt><dd><?= e($paciente['telefone']) ?></dd></div>
    <div><dt class="font-medium">Usuário</dt><dd><?= e($paciente['login']) ?></dd></div>
</dl>

<div class="flex flex-wrap items-center gap-4">
    <a href="/pacientes/">Voltar à lista</a>
    <a href="/pacientes/form.php?id=<?= e($id) ?>">Editar paciente</a>
    <form method="post" action="/pacientes/excluir.php">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <button class="bg-red-800">Excluir paciente</button>
    </form>
</div>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
```

### `public/pacientes/form.php`

Peça uma imagem no cadastro. Na edição, deixar o campo vazio mantém a foto atual.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/pacientes.php';

exigir_perfil('secretaria');
$paciente = isset($_GET['id']) ? buscar_paciente($pdo, id_recebido(INPUT_GET)) : null;
$titulo = $paciente ? 'Editar paciente' : 'Cadastrar paciente';

require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<form method="post" action="/pacientes/salvar.php" enctype="multipart/form-data" class="max-w-lg space-y-4">
    <?= campo_csrf() ?>
    <?php if ($paciente): ?>
        <input type="hidden" name="id" value="<?= e($paciente['id']) ?>">
    <?php endif; ?>
    <label>Nome <input name="nome" value="<?= e($paciente['nome'] ?? '') ?>" maxlength="100" required></label>
    <label>Telefone <input type="tel" name="telefone" value="<?= e($paciente['telefone'] ?? '') ?>" maxlength="20" required></label>
    <label>
        Foto de perfil
        <input type="file" name="foto" accept="image/jpeg,image/png" aria-describedby="ajuda-foto" <?= $paciente ? '' : 'required' ?>>
    </label>
    <p id="ajuda-foto" class="text-sm text-slate-600">
        JPG ou PNG, até 2 MB. <?= $paciente ? 'Deixe em branco para manter a foto atual.' : '' ?>
    </p>
    <label>Usuário <input name="login" value="<?= e($paciente['login'] ?? '') ?>" maxlength="50" required></label>
    <label>
        <?= $paciente ? 'Nova senha (opcional)' : 'Senha' ?>
        <input type="password" name="senha" autocomplete="new-password" maxlength="72" <?= $paciente ? '' : 'required' ?>>
    </label>
    <div class="flex items-center gap-4">
        <button>Salvar</button>
        <a href="/pacientes/">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
```

### `public/pacientes/salvar.php`

`salvar_foto()` usa `move_uploaded_file()` para guardar o arquivo em disco. `pacientes.foto_caminho` recebe um caminho como `storage/pacientes/3f42...jpg`. Depois de gravar uma foto nova, remova a anterior.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/pacientes.php';
require __DIR__ . '/../../php/contas.php';
require __DIR__ . '/../../php/fotos.php';

exigir_perfil('secretaria');
exigir_post();

$id = isset($_POST['id']) ? id_recebido(INPUT_POST) : null;
$nome = texto_post('nome');
$telefone = texto_post('telefone');
$login = texto_post('login');
$senha = (string) filter_input(INPUT_POST, 'senha');
$formulario = $id ? '/pacientes/form.php?id=' . $id : '/pacientes/form.php';

if (!texto_valido($nome, 100) || !texto_valido($telefone, 20)) {
    falhar(422, 'Preencha o nome e o telefone.', $formulario);
}
if (!login_valido($login)) {
    falhar(422, 'Use letras sem acento, números, ponto, hífen ou sublinhado no usuário.', $formulario);
}
if (($id === null || $senha !== '') && !senha_valida($senha)) {
    falhar(422, 'Informe uma senha de até 72 bytes.', $formulario);
}

$fotoNova = null;
$fotoAnterior = null;
$pdo->beginTransaction();

try {
    if ($id !== null) {
        $paciente = buscar_paciente($pdo, $id, true);
        $fotoAnterior = $paciente['foto_caminho'];
    }
    $fotoNova = salvar_foto($_FILES['foto'] ?? null);
    $caminho = $fotoNova ?? $fotoAnterior;
    if ($caminho === null) {
        throw new InvalidArgumentException('Escolha uma foto de perfil.');
    }

    $idConta = salvar_conta($pdo, $id, 'paciente', $login, $senha);
    if ($id === null) {
        $comando = $pdo->prepare('INSERT INTO pacientes (nome, telefone, foto_caminho, id) VALUES (?, ?, ?, ?)');
    } else {
        $comando = $pdo->prepare('UPDATE pacientes SET nome = ?, telefone = ?, foto_caminho = ? WHERE id = ?');
    }
    $comando->execute([$nome, $telefone, $caminho, $idConta]);
    $pdo->commit();
} catch (Throwable $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    remover_foto($fotoNova);

    if ($erro instanceof InvalidArgumentException) {
        falhar(422, $erro->getMessage(), $formulario);
    }
    if ($erro instanceof PDOException && ($erro->errorInfo[1] ?? null) === 1062) {
        falhar(422, 'Já existe uma conta com esse usuário.', $formulario);
    }
    if ($erro instanceof RuntimeException && !$erro instanceof PDOException) {
        falhar(500, $erro->getMessage(), $formulario);
    }
    throw $erro;
}

if ($fotoNova !== null) {
    remover_foto($fotoAnterior);
}
redirecionar('/pacientes/detalhes.php?id=' . $idConta);
```

### `public/pacientes/foto.php`

Como o arquivo está fora de `public/`, esta página usa o caminho do banco para enviar a imagem depois de verificar o perfil da secretária.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/pacientes.php';
require __DIR__ . '/../../php/fotos.php';

exigir_perfil('secretaria');
$paciente = buscar_paciente($pdo, id_recebido(INPUT_GET));
$arquivo = arquivo_foto($paciente['foto_caminho']);

if (!is_file($arquivo)) {
    falhar(404, 'Foto não encontrada.', '/pacientes/');
}

$tipo = pathinfo($arquivo, PATHINFO_EXTENSION) === 'png' ? 'image/png' : 'image/jpeg';
header('Content-Type: ' . $tipo);
header('X-Content-Type-Options: nosniff');
readfile($arquivo);
```

### `public/pacientes/excluir.php`

Exclua a conta e o cadastro. Depois que o banco confirmar a exclusão, remova a foto.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/pacientes.php';
require __DIR__ . '/../../php/fotos.php';

exigir_perfil('secretaria');
exigir_post();

$id = id_recebido(INPUT_POST);
$pdo->beginTransaction();

try {
    $paciente = buscar_paciente($pdo, $id, true);
    $comando = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
    $comando->execute([$id]);
    $pdo->commit();
} catch (PDOException $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (($erro->errorInfo[1] ?? null) === 1451) {
        falhar(409, 'Exclua as consultas deste paciente antes de remover seu cadastro.', '/pacientes/detalhes.php?id=' . $id);
    }
    throw $erro;
}

remover_foto($paciente['foto_caminho']);
redirecionar('/pacientes/');
```

Abra **Pacientes** como secretária. Cadastre um paciente fictício com foto, altere só o telefone e confira nos detalhes se a foto continuou aparecendo. Envie outra foto e confira a substituição. Exclua o cadastro de teste ao terminar.

## 6. Agendar e anotar consultas

Cada consulta guarda os IDs do paciente e do médico. O `JOIN` busca os nomes para a tela. A função `filtro_consultas()` escolhe a condição usada na lista, nos detalhes e no PDF. Para médico e paciente, o `?` recebe o ID da conta que está na sessão.

### `php/consultas.php`

A função `buscar_consulta()` combina esse filtro com o ID da consulta. Ela devolve o atendimento somente para quem pode abrir seus detalhes.

```php
<?php

const SELECT_CONSULTAS = 'SELECT c.*, m.nome AS medico, p.nome AS paciente
    FROM consultas c
    JOIN medicos m ON m.id = c.medico_id
    JOIN pacientes p ON p.id = c.paciente_id';

function filtro_consultas(array $usuario): array
{
    return match ($usuario['perfil']) {
        'secretaria' => ['1 = 1', []],
        'medico' => ['c.medico_id = ?', [$usuario['id']]],
        'paciente' => ['c.paciente_id = ?', [$usuario['id']]],
    };
}

function buscar_consulta(PDO $pdo, array $usuario, int $id): array
{
    [$filtro, $parametros] = filtro_consultas($usuario);
    $comando = $pdo->prepare(SELECT_CONSULTAS . " WHERE $filtro AND c.id = ?");
    $parametros[] = $id;
    $comando->execute($parametros);
    $consulta = $comando->fetch();

    if (!$consulta) {
        falhar(404, 'Consulta não encontrada.', '/consultas/');
    }
    return $consulta;
}

function formatar_data_hora(string $dataHora): string
{
    return (new DateTimeImmutable($dataHora))->format('d/m/Y H:i');
}
```

### `public/consultas/form.php`

Mostre os nomes nos dois `<select>` e envie os IDs selecionados. `datetime-local` envia a data e o horário no mesmo campo.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_perfil('secretaria');
$consulta = isset($_GET['id']) ? buscar_consulta($pdo, $usuario, id_recebido(INPUT_GET)) : null;
$pacientes = $pdo->query('SELECT id, nome FROM pacientes ORDER BY nome')->fetchAll();
$medicos = $pdo->query('SELECT id, nome FROM medicos ORDER BY nome')->fetchAll();
$valorData = $consulta ? (new DateTimeImmutable($consulta['data_hora']))->format('Y-m-d\TH:i') : '';

$titulo = $consulta ? 'Editar agendamento' : 'Agendar consulta';
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<?php if (!$pacientes || !$medicos): ?>
    <p>Cadastre pelo menos um <a href="/pacientes/form.php">paciente</a> e um <a href="/medicos/form.php">médico</a> para agendar.</p>
<?php else: ?>
    <form method="post" action="/consultas/salvar.php" class="max-w-lg space-y-4">
        <?= campo_csrf() ?>
        <?php if ($consulta): ?>
            <input type="hidden" name="id" value="<?= e($consulta['id']) ?>">
        <?php endif; ?>
        <label>
            Paciente
            <select name="paciente_id" required>
                <option value="">Selecione</option>
                <?php foreach ($pacientes as $paciente): ?>
                    <option value="<?= e($paciente['id']) ?>" <?= $paciente['id'] === ($consulta['paciente_id'] ?? null) ? 'selected' : '' ?>>
                        <?= e($paciente['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Médico
            <select name="medico_id" required>
                <option value="">Selecione</option>
                <?php foreach ($medicos as $medico): ?>
                    <option value="<?= e($medico['id']) ?>" <?= $medico['id'] === ($consulta['medico_id'] ?? null) ? 'selected' : '' ?>>
                        <?= e($medico['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Data e hora <input type="datetime-local" name="data_hora" value="<?= e($valorData) ?>" required></label>
        <div class="flex items-center gap-4">
            <button>Salvar</button>
            <a href="/consultas/">Cancelar</a>
        </div>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
```

### `public/consultas/salvar.php`

Converta a data e a hora para o formato aceito pelo MySQL. O cadastro cria uma consulta com ID próprio e a edição usa o ID existente.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_perfil('secretaria');
exigir_post();

$id = isset($_POST['id']) ? id_recebido(INPUT_POST) : null;
$pacienteId = id_recebido(INPUT_POST, 'paciente_id');
$medicoId = id_recebido(INPUT_POST, 'medico_id');
$valorData = texto_post('data_hora');
$formulario = $id ? '/consultas/form.php?id=' . $id : '/consultas/form.php';

if (!preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}\z/', $valorData)) {
    falhar(422, 'Informe uma data e hora válidas.', $formulario);
}
$dataHora = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $valorData);
if (!$dataHora || $dataHora->format('Y-m-d\TH:i') !== $valorData) {
    falhar(422, 'Informe uma data e hora válidas.', $formulario);
}

try {
    if ($id === null) {
        $comando = $pdo->prepare("INSERT INTO consultas (paciente_id, medico_id, data_hora, anotacoes) VALUES (?, ?, ?, '')");
        $comando->execute([$pacienteId, $medicoId, $dataHora->format('Y-m-d H:i:s')]);
        $id = (int) $pdo->lastInsertId();
    } else {
        buscar_consulta($pdo, $usuario, $id);
        $comando = $pdo->prepare('UPDATE consultas SET paciente_id = ?, medico_id = ?, data_hora = ? WHERE id = ?');
        $comando->execute([$pacienteId, $medicoId, $dataHora->format('Y-m-d H:i:s'), $id]);
    }
} catch (PDOException $erro) {
    if (($erro->errorInfo[1] ?? null) === 1452) {
        falhar(422, 'Selecione um médico e um paciente cadastrados.', $formulario);
    }
    throw $erro;
}

redirecionar('/consultas/detalhes.php?id=' . $id);
```

### `public/consultas/index.php`

**Substitua todo o conteúdo da página provisória do passo 3.** A lista agora carrega as consultas que o usuário da sessão tem permissão para ver.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_login();
[$filtro, $parametros] = filtro_consultas($usuario);
$comando = $pdo->prepare(SELECT_CONSULTAS . " WHERE $filtro ORDER BY c.data_hora, c.id");
$comando->execute($parametros);
$consultas = $comando->fetchAll();

$titulo = $usuario['perfil'] === 'secretaria' ? 'Consultas' : 'Minhas consultas';
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<?php if ($usuario['perfil'] === 'secretaria'): ?>
    <p><a href="/consultas/form.php">Agendar consulta</a></p>
<?php endif; ?>

<?php if ($consultas): ?>
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="w-full">
            <thead class="bg-slate-100">
                <tr><th scope="col">Data e hora</th><th scope="col">Paciente</th><th scope="col">Médico</th></tr>
            </thead>
            <tbody>
                <?php foreach ($consultas as $consulta): ?>
                    <tr>
                        <td class="whitespace-nowrap">
                            <a href="/consultas/detalhes.php?id=<?= e($consulta['id']) ?>"><?= e(formatar_data_hora($consulta['data_hora'])) ?></a>
                        </td>
                        <td><?= e($consulta['paciente']) ?></td>
                        <td><?= e($consulta['medico']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p>Nenhuma consulta agendada.</p>
<?php endif; ?>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
```

### `public/consultas/detalhes.php`

A secretária e o médico autorizado veem o formulário de anotações. O paciente lê o texto. O link **Exportar PDF** será testado depois de criar o arquivo do passo 7.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_login();
$id = id_recebido(INPUT_GET);
$consulta = buscar_consulta($pdo, $usuario, $id);
$anotacoes = $consulta['anotacoes'];
$titulo = 'Consulta #' . $id;

require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<dl class="grid gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-3">
    <div><dt class="font-medium">Paciente</dt><dd><?= e($consulta['paciente']) ?></dd></div>
    <div><dt class="font-medium">Médico</dt><dd><?= e($consulta['medico']) ?></dd></div>
    <div><dt class="font-medium">Data e hora</dt><dd><?= e(formatar_data_hora($consulta['data_hora'])) ?></dd></div>
</dl>

<?php if ($usuario['perfil'] === 'paciente'): ?>
    <section class="space-y-2">
        <h2 class="font-medium">Anotações</h2>
        <p class="whitespace-pre-wrap wrap-break-word"><?= e($anotacoes !== '' ? $anotacoes : 'Nenhuma anotação registrada.') ?></p>
    </section>
<?php else: ?>
    <form method="post" action="/consultas/anotacoes.php" class="max-w-lg space-y-3">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <label>
            Anotações
            <textarea name="anotacoes" rows="5" maxlength="5000"><?= e($anotacoes) ?></textarea>
        </label>
        <button>Salvar anotações</button>
    </form>
<?php endif; ?>

<div class="flex flex-wrap items-center gap-4">
    <a href="/consultas/">Voltar à lista</a>
    <a href="/consultas/pdf.php?id=<?= e($id) ?>">Exportar PDF</a>
    <?php if ($usuario['perfil'] === 'secretaria'): ?>
        <a href="/consultas/form.php?id=<?= e($id) ?>">Editar agendamento</a>
        <form method="post" action="/consultas/excluir.php">
            <?= campo_csrf() ?>
            <input type="hidden" name="id" value="<?= e($id) ?>">
            <button class="bg-red-800">Excluir consulta</button>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
```

### `public/consultas/anotacoes.php`

Grave apenas a coluna `anotacoes`. Para um médico, o `WHERE` também exige que a consulta pertença a ele.

```php
<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_login();
if ($usuario['perfil'] === 'paciente') {
    falhar(403, 'Seu perfil não pode editar anotações.', '/consultas/');
}
exigir_post();

$id = id_recebido(INPUT_POST);
buscar_consulta($pdo, $usuario, $id);
$anotacoes = texto_post('anotacoes');

if ($anotacoes !== '' && !texto_valido($anotacoes, 5000)) {
    falhar(422, 'Escreva uma anotação de até 5.000 caracteres.', '/consultas/detalhes.php?id=' . $id);
}

[$filtro, $parametros] = filtro_consultas($usuario);
$comando = $pdo->prepare("UPDATE consultas c SET c.anotacoes = ? WHERE c.id = ? AND $filtro");
$comando->execute([$anotacoes, $id, ...$parametros]);

redirecionar('/consultas/detalhes.php?id=' . $id);
```

### `public/consultas/excluir.php`

Apenas a secretária pode excluir uma consulta pelo formulário POST.

```php
<?php

require __DIR__ . '/../../php/inicio.php';

exigir_perfil('secretaria');
exigir_post();

$id = id_recebido(INPUT_POST);
$comando = $pdo->prepare('DELETE FROM consultas WHERE id = ?');
$comando->execute([$id]);

if ($comando->rowCount() === 0) {
    falhar(404, 'Consulta não encontrada.', '/consultas/');
}
redirecionar('/consultas/');
```

Como secretária, abra **Consultas**, pressione `Ctrl+F5` e confira os quatro atendimentos da carga inicial. Se a mensagem da agenda provisória ainda aparecer, pare o servidor com `Ctrl+C`, execute novamente `php -S localhost:8012 -t public` e recarregue a agenda.

Abra o atendimento de Ana com Clara em **20/05/2030 às 09:00**. Depois, entre como `medico.clara`, abra o mesmo atendimento e salve uma anotação fictícia. Confira o texto após salvar.

## 7. Exportar consultas em PDF

No CMD usado para criar os arquivos, instale o Dompdf. O Composer cria `composer.json`, `composer.lock` e a pasta `vendor/`, que contém `autoload.php`. [Composer — comando require](https://getcomposer.org/doc/03-cli.md#require-r) · [Dompdf](https://github.com/dompdf/dompdf)

```bat
composer require "dompdf/dompdf:^3.1"
```

### `public/consultas/pdf.php`

O PHP busca a consulta com a mesma função usada nos detalhes. `ob_get_clean()` devolve o HTML montado e o Dompdf usa esse texto para gerar um PDF com o ID, os nomes, a data, a hora e as anotações.

```php
<?php

use Dompdf\Dompdf;

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_login();
$id = id_recebido(INPUT_GET);
$consulta = buscar_consulta($pdo, $usuario, $id);
$anotacoes = $consulta['anotacoes'];

$autoload = __DIR__ . '/../../vendor/autoload.php';
if (!is_file($autoload)) {
    falhar(500, 'Execute composer install na pasta do tutorial.', '/consultas/detalhes.php?id=' . $id);
}
require $autoload;

ob_start();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Consulta #<?= e($id) ?></title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11pt; }
        h1 { font-size: 20pt; }
        h2 { font-size: 13pt; }
        p { overflow-wrap: break-word; }
    </style>
</head>
<body>
    <h1>Consulta #<?= e($id) ?></h1>
    <p><strong>Paciente</strong> <?= e($consulta['paciente']) ?></p>
    <p><strong>Médico</strong> <?= e($consulta['medico']) ?></p>
    <p><strong>Data e hora</strong> <?= e(formatar_data_hora($consulta['data_hora'])) ?></p>
    <h2>Anotações</h2>
    <p><?= nl2br(e($anotacoes !== '' ? $anotacoes : 'Nenhuma anotação registrada.')) ?></p>
</body>
</html>
<?php
$html = ob_get_clean();

$pdf = new Dompdf();
$pdf->loadHtml($html, 'UTF-8');
$pdf->setPaper('A4');
$pdf->render();
$pdf->stream('consulta-' . $id . '.pdf');
```

Abra o atendimento que você anotou no passo anterior, clique em **Exportar PDF** e confira se o texto aparece no arquivo.

## 8. Testar os três perfis

As contas de demonstração usam a senha `clinica123`. Clique em **Sair** antes de trocar de perfil ou use perfis separados do navegador.

| Usuário | O que aparece com a carga inicial |
| --- | --- |
| `secretaria` | Quatro consultas e os menus **Pacientes** e **Médicos**. |
| `medico.clara` | Três consultas, com Ana e Bruno. |
| `medico.paulo` | Uma consulta, com Ana. |
| `paciente.ana` | Três consultas, com Clara e Paulo. |
| `paciente.bruno` | Uma consulta, com Clara. |

1. **Secretária.** Escolha um paciente e um médico da carga inicial. Agende duas consultas para esse par em horários diferentes. Abra as duas, confira os IDs e edite um horário.
2. **Médico.** Entre como `medico.clara`. Abra o atendimento de Ana em 20/05/2030, salve anotações e confira o PDF.
3. **Paciente.** Entre como `paciente.ana` e confira a anotação e o PDF. Copie os endereços de detalhes e exportação desse atendimento. Entre como `paciente.bruno` e abra os mesmos endereços. O resultado esperado é **Consulta não encontrada** nos dois casos.
4. **Exclusão.** Volte à conta de secretária e exclua as duas consultas que você criou.

Pressione `Ctrl+C` no CMD do servidor ao terminar.
