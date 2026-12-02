# Tutorial passo a passo — Clínica médica com PHP e MySQL

Você vai praticar o conteúdo das apostilas: [sessões e autenticação (08)](../08-sessoes-autenticacao/), [relacionamento N–N (09)](../09-relacionamentos-n-n/), [upload de arquivos (10)](../10-upload-arquivos/) e [Composer e Dompdf (11)](../11-composer/).

O secretário cadastra médicos e pacientes e gerencia os agendamentos. Cada médico vê as próprias consultas e registra anotações. Cada paciente lê os detalhes das próprias consultas. Os três perfis podem exportar em PDF as consultas que conseguem abrir.

## 1. Criar a pasta do projeto

Use PHP, MySQL e Composer no Windows. Abra o **CMD**, crie as pastas e abra `clinica-web1-minimalista` no editor. Crie cada arquivo no caminho indicado pelo subtítulo e salve em UTF-8. [Ambiente do Web 1 no Windows](../../apoio/ambiente-web1-windows/) · [Instalar o Composer](../11-composer/#3-instalar-o-composer-no-windows)

```bat
mkdir clinica-web1-minimalista
cd clinica-web1-minimalista
mkdir php\layout
mkdir php\medico
mkdir php\paciente\fotos
mkdir php\consulta
```

## 2. Criar as tabelas e o primeiro acesso

Cada tipo de conta tem sua própria tabela. A tabela `consultas` liga médicos e pacientes em um relacionamento **N–N**. Cada atendimento tem data, hora e anotações próprias. Um médico pode atender o mesmo paciente várias vezes. Por isso, a chave primária da consulta é `id`, gerado para cada atendimento.

### `banco.sql`

```sql
CREATE DATABASE clinica_web1_basica;
USE clinica_web1_basica;

-- A senha de cada conta será guardada como hash.
CREATE TABLE secretarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL
);

CREATE TABLE medicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    crm VARCHAR(20) NOT NULL,
    especialidade VARCHAR(100) NOT NULL,
    login VARCHAR(50) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL
);

CREATE TABLE pacientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    foto_caminho VARCHAR(255),
    login VARCHAR(50) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL
);

-- Cada atendimento tem seu próprio ID, mesmo quando o par se repete.
CREATE TABLE consultas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medico_id INT NOT NULL,
    paciente_id INT NOT NULL,
    data_hora DATETIME NOT NULL,
    anotacoes TEXT,
    FOREIGN KEY (medico_id) REFERENCES medicos(id),
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id)
);
```

Abra o MySQL no CMD, na pasta do projeto.

```bat
mysql -u root -p
```

Se o MySQL estiver em outra porta, informe-a com `-P`. Por exemplo, para a porta 3307 use `mysql -u root -p -h 127.0.0.1 -P 3307` e coloque a mesma porta em `php/conexao.php`. [Opções de conexão do MySQL](https://dev.mysql.com/doc/refman/8.4/en/connection-options.html)

Informe a senha do MySQL e execute o SQL no prompt `mysql>`. `SHOW TABLES` deve listar as quatro tabelas.

```sql
SOURCE banco.sql;
SHOW TABLES;
EXIT;
```

No CMD, gere o hash da senha fictícia do secretário.

```bat
php -r "echo password_hash('clinica123', PASSWORD_DEFAULT), PHP_EOL;"
```

Copie a linha que o PHP imprimiu. Entre novamente no MySQL com o mesmo comando, troque `COLE_O_HASH_AQUI` pelo hash copiado e execute.

```sql
USE clinica_web1_basica;
INSERT INTO secretarios (login, senha) VALUES ('secretario', 'COLE_O_HASH_AQUI');
EXIT;
```

### `php/conexao.php`

O exemplo usa `root` como usuário e senha do MySQL. Ajuste esses valores ou a porta se a sua instalação for diferente.

```php
<?php
$dbname = 'clinica_web1_basica';
$usuario = 'root';
$senha = 'root';
$porta = 3306;

// Abre a conexão com o banco da clínica.
$pdo = new PDO(
    "mysql:host=127.0.0.1;port=$porta;dbname=$dbname;charset=utf8mb4",
    $usuario,
    $senha
);
```

## 3. Montar o login e o layout

O servidor usa `php/` como raiz do site. `./` começa na pasta da página e `../` sobe um nível. Por exemplo, `../layout/cabecalho.php` parte de `medico/`. Arquivos compartilhados usam `$_SERVER['DOCUMENT_ROOT']` para partir da raiz do site. [PHP — caminhos em arquivos incluídos](https://www.php.net/manual/pt_BR/function.include.php)

O formulário envia usuário, senha e perfil. O perfil indica em qual tabela buscar a conta. A página confere a senha com `password_verify()` e guarda o ID e o perfil na sessão.

### `php/index.php`

```php
<?php
session_name('clinica_web1_agenda');
session_start();

if (isset($_SESSION['id'])) {
    header('Location: /consulta/');
    exit;
}

$erro = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require './conexao.php';

    // O perfil escolhe uma das tabelas da clínica.
    $tabelas = ['secretario' => 'secretarios', 'medico' => 'medicos', 'paciente' => 'pacientes'];
    $perfil = $_POST['perfil'];
    $tabela = $tabelas[$perfil] ?? null;

    if ($tabela) {
        $comando = $pdo->prepare("SELECT id, senha FROM $tabela WHERE login = ?");
        $comando->execute([$_POST['login']]);
        $conta = $comando->fetch();

        // Confere a senha e guarda o acesso na sessão.
        if ($conta && password_verify($_POST['senha'], $conta['senha'])) {
            session_regenerate_id(true);
            $_SESSION['id'] = $conta['id'];
            $_SESSION['perfil'] = $perfil;
            header('Location: /consulta/');
            exit;
        }
    }
    $erro = true;
}

$titulo = 'Entrar';
require './layout/cabecalho.php';
?>
<?php if ($erro): ?>
    <p role="alert">Usuário ou senha incorretos.</p>
<?php endif; ?>
<form method="post">
    <p><label>Perfil
        <select name="perfil" class="border">
            <option value="secretario">Secretário</option>
            <option value="medico">Médico</option>
            <option value="paciente">Paciente</option>
        </select>
    </label></p>
    <p><label>Usuário <input name="login" class="border" required></label></p>
    <p><label>Senha <input type="password" name="senha" class="border" required></label></p>
    <button class="border px-2">Entrar</button>
</form>
<?php require './layout/rodape.php'; ?>
```

### `php/verificar_login.php`

Este arquivo verifica a sessão e abre o PDO para as páginas protegidas. A função `texto()` deixa o conteúdo digitado aparecer como texto no HTML.

```php
<?php
session_name('clinica_web1_agenda');
session_start();

// Quem ainda precisa entrar volta ao login.
if (!isset($_SESSION['id'])) {
    header('Location: /');
    exit;
}

require $_SERVER['DOCUMENT_ROOT'] . '/conexao.php';

// Exibe dados digitados como texto, inclusive dentro de campos do formulário.
function texto(string $valor): string
{
    return strtr($valor, ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;', '"' => '&quot;', "'" => '&#39;']);
}
```

### `php/secretario.php`

Use este arquivo onde só o secretário pode entrar. Ele também protege as actions abertas por URL direta.

```php
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/verificar_login.php';

// Só o secretário pode gerenciar os cadastros.
if ($_SESSION['perfil'] !== 'secretario') {
    http_response_code(403);
    exit('Acesso restrito ao secretário.');
}
```

### `php/sair.php`

```php
<?php
session_name('clinica_web1_agenda');
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// Encerra a sessão e volta ao login.
session_destroy();
header('Location: /');
exit;
```

### `php/layout/cabecalho.php`

O layout usa Tailwind pelo CDN para dar espaço aos textos e marcar links, campos e botões.

```php
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $titulo ?> · Clínica médica</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="mx-auto max-w-3xl p-4">
    <header class="mb-4 border-b">
        <p class="font-bold">Clínica médica</p>
        <!-- O menu aparece depois do login. -->
        <?php if (isset($_SESSION['id'])): ?>
            <nav aria-label="Menu principal" class="flex flex-wrap gap-4">
                <a href="/consulta/" class="underline">Consultas</a>
                <?php if ($_SESSION['perfil'] === 'secretario'): ?>
                    <a href="/medico/" class="underline">Médicos</a>
                    <a href="/paciente/" class="underline">Pacientes</a>
                <?php endif; ?>
                <form method="post" action="/sair.php">
                    <button class="underline">Sair</button>
                </form>
            </nav>
        <?php endif; ?>
    </header>
    <main class="space-y-3">
        <h1 class="text-xl font-bold"><?= $titulo ?></h1>
```

### `php/layout/rodape.php`

```php
</main>
</body>
</html>
```

## 4. Cadastrar médicos

O secretário preenche o cadastro e cria o login no mesmo formulário. Ao editar, altera os dados do médico. O banco guarda a senha com `password_hash()` no cadastro.

### `php/medico/index.php`

```php
<?php
require '../secretario.php';

// Busca os dados usados na lista de médicos.
$registros = $pdo->query('SELECT id, nome, crm FROM medicos ORDER BY nome')->fetchAll();
$titulo = 'Médicos';
require '../layout/cabecalho.php';
?>
<p><a href="./medico/form.php" class="underline">Cadastrar médico</a></p>
<ul>
    <?php foreach ($registros as $registro): ?>
        <li>
            <a href="detalhes.php?id=<?= $registro['id'] ?>" class="underline"><?= texto($registro['nome']) ?></a>
            · <?= texto($registro['crm']) ?>
        </li>
    <?php endforeach; ?>
</ul>
<?php require '../layout/rodape.php'; ?>
```

### `php/medico/form.php`

O campo oculto `id` é enviado só na edição. A action usa esse campo para decidir entre `INSERT` e `UPDATE`.

```php
<?php
require '../secretario.php';

// Com ID na URL, preenche o formulário para editar.
$registro = null;
if (isset($_GET['id'])) {
    $comando = $pdo->prepare('SELECT id, nome, crm, especialidade FROM medicos WHERE id = ?');
    $comando->execute([$_GET['id']]);
    $registro = $comando->fetch();
    if (!$registro) {
        http_response_code(404);
        exit('Cadastro não encontrado.');
    }
}

$titulo = $registro ? 'Editar médico' : 'Cadastrar médico';
require '../layout/cabecalho.php';
?>
<form method="post" action="salvar.php" class="space-y-2">
    <?php if ($registro): ?>
        <input type="hidden" name="id" value="<?= $registro['id'] ?>">
    <?php endif; ?>
    <p><label>Nome <input name="nome" class="border" value="<?= texto($registro['nome'] ?? '') ?>" required></label></p>
    <p><label>CRM <input name="crm" class="border" value="<?= texto($registro['crm'] ?? '') ?>" required></label></p>
    <p><label>Especialidade <input name="especialidade" class="border" value="<?= texto($registro['especialidade'] ?? '') ?>" required></label></p>
    <?php if (!$registro): ?>
        <p><label>Usuário <input name="login" class="border" required></label></p>
        <p><label>Senha <input type="password" name="senha" class="border" required></label></p>
    <?php endif; ?>
    <button class="border px-2">Salvar</button>
    <a href="/medico/" class="underline">Voltar</a>
</form>
<?php require '../layout/rodape.php'; ?>
```

### `php/medico/salvar.php`

```php
<?php
require '../secretario.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// A edição recebe o ID pelo formulário.
if (isset($_POST['id'])) {
    $comando = $pdo->prepare('UPDATE medicos SET nome = ?, crm = ?, especialidade = ? WHERE id = ?');
    $comando->execute([$_POST['nome'], $_POST['crm'], $_POST['especialidade'], $_POST['id']]);
} else {
    // O cadastro grava o hash da senha.
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $comando = $pdo->prepare('INSERT INTO medicos (nome, crm, especialidade, login, senha) VALUES (?, ?, ?, ?, ?)');
    try {
        $comando->execute([$_POST['nome'], $_POST['crm'], $_POST['especialidade'], $_POST['login'], $senha]);
    } catch (PDOException $erro) {
        if (($erro->errorInfo[1] ?? null) === 1062) {
            http_response_code(409);
            exit('Esse usuário já está em uso. Volte ao formulário e escolha outro.');
        }
        throw $erro;
    }
}

header('Location: /medico/');
exit;
```

### `php/medico/detalhes.php`

```php
<?php
require '../secretario.php';

// Busca o médico pelo ID vindo na URL.
$comando = $pdo->prepare('SELECT id, nome, crm, especialidade FROM medicos WHERE id = ?');
$comando->execute([$_GET['id'] ?? 0]);
$registro = $comando->fetch();

if (!$registro) {
    http_response_code(404);
    exit('Cadastro não encontrado.');
}

$titulo = texto($registro['nome']);
require '../layout/cabecalho.php';
?>
<p>CRM: <?= texto($registro['crm']) ?></p>
<p>Especialidade: <?= texto($registro['especialidade']) ?></p>
<p><a href="form.php?id=<?= $registro['id'] ?>" class="underline">Editar médico</a></p>
<form method="post" action="excluir.php">
    <input type="hidden" name="id" value="<?= $registro['id'] ?>">
    <button class="border px-2">Excluir médico</button>
</form>
<p><a href="/medico/" class="underline">Voltar</a></p>
<?php require '../layout/rodape.php'; ?>
```

### `php/medico/excluir.php`

```php
<?php
require '../secretario.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

try {
    $comando = $pdo->prepare('DELETE FROM medicos WHERE id = ?');
    $comando->execute([$_POST['id']]);
} catch (PDOException $erro) {
    // O banco impede excluir um médico com consultas.
    if (($erro->errorInfo[1] ?? null) === 1451) {
        http_response_code(409);
        exit('Exclua primeiro as consultas deste cadastro.');
    }
    throw $erro;
}

header('Location: /medico/');
exit;
```

## 5. Cadastrar pacientes

O formulário do paciente é parecido com o do médico. A foto é opcional. `enctype` permite enviar o arquivo, e a action o recebe por `$_FILES`. O banco guarda o caminho em `foto_caminho`.

### `php/paciente/index.php`

```php
<?php
require '../secretario.php';

// Busca os dados usados na lista de pacientes.
$registros = $pdo->query('SELECT id, nome, telefone FROM pacientes ORDER BY nome')->fetchAll();
$titulo = 'Pacientes';
require '../layout/cabecalho.php';
?>
<p><a href="form.php" class="underline">Cadastrar paciente</a></p>
<ul>
    <?php foreach ($registros as $registro): ?>
        <li>
            <a href="detalhes.php?id=<?= $registro['id'] ?>" class="underline"><?= texto($registro['nome']) ?></a>
            · <?= texto($registro['telefone']) ?>
        </li>
    <?php endforeach; ?>
</ul>
<?php require '../layout/rodape.php'; ?>
```

### `php/paciente/form.php`

O campo oculto `id` é enviado só na edição. A action usa esse campo para decidir entre `INSERT` e `UPDATE`.

```php
<?php
require '../secretario.php';

// Com ID na URL, preenche o formulário para editar.
$registro = null;
if (isset($_GET['id'])) {
    $comando = $pdo->prepare('SELECT id, nome, telefone FROM pacientes WHERE id = ?');
    $comando->execute([$_GET['id']]);
    $registro = $comando->fetch();
    if (!$registro) {
        http_response_code(404);
        exit('Cadastro não encontrado.');
    }
}

$titulo = $registro ? 'Editar paciente' : 'Cadastrar paciente';
require '../layout/cabecalho.php';
?>
<form method="post" action="salvar.php" enctype="multipart/form-data" class="space-y-2">
    <?php if ($registro): ?>
        <input type="hidden" name="id" value="<?= $registro['id'] ?>">
    <?php endif; ?>
    <p><label>Nome <input name="nome" class="border" value="<?= texto($registro['nome'] ?? '') ?>" required></label></p>
    <p><label>Telefone <input name="telefone" class="border" value="<?= texto($registro['telefone'] ?? '') ?>" required></label></p>
    <p><label>Foto (JPG) <input type="file" name="foto" accept="image/jpeg" class="border"></label></p>
    <?php if (!$registro): ?>
        <p><label>Usuário <input name="login" class="border" required></label></p>
        <p><label>Senha <input type="password" name="senha" class="border" required></label></p>
    <?php endif; ?>
    <button class="border px-2">Salvar</button>
    <a href="/paciente/" class="underline">Voltar</a>
</form>
<?php require '../layout/rodape.php'; ?>
```

### `php/paciente/salvar.php`

A action usa `move_uploaded_file()` para guardar o JPG. Sem foto nova, o `UPDATE` reaproveita o caminho atual. Ao trocar a foto, o arquivo antigo é removido depois de gravar o novo caminho.

```php
<?php
require '../secretario.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// O PHP descarta o formulário inteiro se o envio passar do limite total.
if (!$_POST) {
    http_response_code(400);
    exit('Nenhum dado recebido. Se enviou uma foto, escolha um JPG menor.');
}

$id = $_POST['id'] ?? null;
// Na edição, busca o caminho da foto atual.
$fotoAnterior = null;
if ($id !== null) {
    $comando = $pdo->prepare('SELECT foto_caminho FROM pacientes WHERE id = ?');
    $comando->execute([$id]);
    $fotoAnterior = $comando->fetchColumn();
    if ($fotoAnterior === false) {
        http_response_code(404);
        exit('Paciente não encontrado.');
    }
}

$novaFoto = null;
$foto = $_FILES['foto'] ?? null;
// Valida o JPG e guarda o arquivo enviado.
if ($foto && $foto['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($foto['error'] === UPLOAD_ERR_INI_SIZE) {
        http_response_code(413);
        exit('A foto ultrapassa o limite de envio do PHP. Escolha um JPG menor.');
    }
    $imagem = $foto['error'] === UPLOAD_ERR_OK ? @getimagesize($foto['tmp_name']) : false;
    if (($imagem[2] ?? null) !== IMAGETYPE_JPEG) {
        http_response_code(400);
        exit('Envie uma imagem JPG.');
    }
    $novaFoto = 'paciente/fotos/' . bin2hex(random_bytes(8)) . '.jpg';
    if (!move_uploaded_file($foto['tmp_name'], '../' . $novaFoto)) {
        http_response_code(500);
        exit('Não foi possível salvar a foto.');
    }
}

try {
    // Mantém a foto atual quando o formulário chega sem outra.
    if ($id !== null) {
        $comando = $pdo->prepare('UPDATE pacientes SET nome = ?, telefone = ?, foto_caminho = ? WHERE id = ?');
        $comando->execute([$_POST['nome'], $_POST['telefone'], $novaFoto ?? $fotoAnterior, $id]);
    } else {
        $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
        $comando = $pdo->prepare('INSERT INTO pacientes (nome, telefone, foto_caminho, login, senha) VALUES (?, ?, ?, ?, ?)');
        $comando->execute([$_POST['nome'], $_POST['telefone'], $novaFoto, $_POST['login'], $senha]);
    }
} catch (PDOException $erro) {
    if ($novaFoto !== null) {
        unlink('../' . $novaFoto);
    }
    if (($erro->errorInfo[1] ?? null) === 1062) {
        http_response_code(409);
        exit('Esse usuário já está em uso. Volte ao formulário e escolha outro.');
    }
    throw $erro;
}

// Remove a foto antiga depois de gravar o novo caminho.
if ($novaFoto !== null && $fotoAnterior !== null) {
    unlink('../' . $fotoAnterior);
}

header('Location: /paciente/');
exit;
```

### `php/paciente/detalhes.php`

```php
<?php
require '../secretario.php';

// Busca o paciente pelo ID vindo na URL.
$comando = $pdo->prepare('SELECT id, nome, telefone, foto_caminho FROM pacientes WHERE id = ?');
$comando->execute([$_GET['id'] ?? 0]);
$registro = $comando->fetch();

if (!$registro) {
    http_response_code(404);
    exit('Cadastro não encontrado.');
}

$titulo = texto($registro['nome']);
require '../layout/cabecalho.php';
?>
<p>Telefone: <?= texto($registro['telefone']) ?></p>
<?php if ($registro['foto_caminho']): ?>
    <img src="/<?= texto($registro['foto_caminho']) ?>" width="120" alt="Foto do paciente">
<?php elseif (is_file('foto-padrao.jpg')): ?>
    <img src="/paciente/foto-padrao.jpg" width="120" alt="Foto padrão do paciente">
<?php else: ?>
    <p>Paciente sem foto.</p>
<?php endif; ?>
<p><a href="form.php?id=<?= $registro['id'] ?>" class="underline">Editar paciente</a></p>
<form method="post" action="excluir.php">
    <input type="hidden" name="id" value="<?= $registro['id'] ?>">
    <button class="border px-2">Excluir paciente</button>
</form>
<p><a href="/paciente/" class="underline">Voltar</a></p>
<?php require '../layout/rodape.php'; ?>
```

### `php/paciente/excluir.php`

```php
<?php
require '../secretario.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// Lê o caminho da foto antes de apagar o cadastro.
$comando = $pdo->prepare('SELECT foto_caminho FROM pacientes WHERE id = ?');
$comando->execute([$_POST['id']]);
$caminho = $comando->fetchColumn();

try {
    $comando = $pdo->prepare('DELETE FROM pacientes WHERE id = ?');
    $comando->execute([$_POST['id']]);
} catch (PDOException $erro) {
    if (($erro->errorInfo[1] ?? null) === 1451) {
        http_response_code(409);
        exit('Exclua primeiro as consultas deste cadastro.');
    }
    throw $erro;
}

// Remove a foto depois que o banco exclui o paciente.
if ($caminho) {
    unlink('../' . $caminho);
}

header('Location: /paciente/');
exit;
```

Se quiser exibir uma foto quando `foto_caminho` for `NULL`, escolha uma imagem fictícia e salve como `php/paciente/foto-padrao.jpg`.

## 6. Agendar e anotar consultas

O formulário envia os IDs de um médico e de um paciente já cadastrados. Na lista e nos detalhes, o `JOIN` busca os nomes. As páginas usam o ID e o perfil da sessão para decidir quais consultas mostrar.

### `php/consulta/index.php`

```php
<?php
require '../verificar_login.php';

// O JOIN traz os nomes do paciente e do médico.
$sql = 'SELECT c.id, c.data_hora, p.nome AS paciente, m.nome AS medico
        FROM consultas c
        JOIN pacientes p ON p.id = c.paciente_id
        JOIN medicos m ON m.id = c.medico_id';

// Cada perfil vê as consultas a que tem acesso.
$parametros = [];
if ($_SESSION['perfil'] === 'medico') {
    $sql .= ' WHERE c.medico_id = ?';
    $parametros[] = $_SESSION['id'];
} elseif ($_SESSION['perfil'] === 'paciente') {
    $sql .= ' WHERE c.paciente_id = ?';
    $parametros[] = $_SESSION['id'];
}

$comando = $pdo->prepare($sql . ' ORDER BY c.data_hora');
$comando->execute($parametros);
$consultas = $comando->fetchAll();
$titulo = $_SESSION['perfil'] === 'secretario' ? 'Consultas' : 'Minhas consultas';
require '../layout/cabecalho.php';
?>
<?php if ($_SESSION['perfil'] === 'secretario'): ?>
    <p><a href="form.php" class="underline">Agendar consulta</a></p>
<?php endif; ?>
<?php if (!$consultas): ?>
    <p>Nenhuma consulta agendada.</p>
<?php endif; ?>
<ul>
    <?php foreach ($consultas as $consulta): ?>
        <li>
            <a href="detalhes.php?id=<?= $consulta['id'] ?>" class="underline">
                <?= date('d/m/Y H:i', strtotime($consulta['data_hora'])) ?>
            </a>
            · <?= texto($consulta['paciente']) ?> · <?= texto($consulta['medico']) ?>
        </li>
    <?php endforeach; ?>
</ul>
<?php require '../layout/rodape.php'; ?>
```

### `php/consulta/form.php`

```php
<?php
require '../secretario.php';

// Com ID na URL, carrega o agendamento para editar.
$consulta = null;
if (isset($_GET['id'])) {
    $comando = $pdo->prepare('SELECT * FROM consultas WHERE id = ?');
    $comando->execute([$_GET['id']]);
    $consulta = $comando->fetch();
    if (!$consulta) {
        http_response_code(404);
        exit('Consulta não encontrada.');
    }
}

// Carrega as opções dos dois campos de seleção.
$medicos = $pdo->query('SELECT id, nome FROM medicos ORDER BY nome')->fetchAll();
$pacientes = $pdo->query('SELECT id, nome FROM pacientes ORDER BY nome')->fetchAll();
$dataHora = $consulta ? date('Y-m-d\TH:i', strtotime($consulta['data_hora'])) : '';
$titulo = $consulta ? 'Editar agendamento' : 'Agendar consulta';
require '../layout/cabecalho.php';
?>
<?php if (!$medicos || !$pacientes): ?>
    <p>Cadastre um médico e um paciente antes de agendar.</p>
<?php else: ?>
    <form method="post" action="salvar.php" class="space-y-2">
        <?php if ($consulta): ?>
            <input type="hidden" name="id" value="<?= $consulta['id'] ?>">
        <?php endif; ?>
        <p><label>Médico
            <select name="medico_id" class="border" required>
                <option value="">Selecione</option>
                <?php foreach ($medicos as $medico): ?>
                    <option value="<?= $medico['id'] ?>" <?= $medico['id'] == ($consulta['medico_id'] ?? null) ? 'selected' : '' ?>>
                        <?= texto($medico['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label></p>
        <p><label>Paciente
            <select name="paciente_id" class="border" required>
                <option value="">Selecione</option>
                <?php foreach ($pacientes as $paciente): ?>
                    <option value="<?= $paciente['id'] ?>" <?= $paciente['id'] == ($consulta['paciente_id'] ?? null) ? 'selected' : '' ?>>
                        <?= texto($paciente['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label></p>
        <p><label>Data e hora <input type="datetime-local" name="data_hora" class="border" value="<?= $dataHora ?>" required></label></p>
        <button class="border px-2">Salvar</button>
    </form>
<?php endif; ?>
<p><a href="/consulta/" class="underline">Voltar</a></p>
<?php require '../layout/rodape.php'; ?>
```

### `php/consulta/salvar.php`

```php
<?php
require '../secretario.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// Converte a data e a hora do formulário para o MySQL.
$dataHora = str_replace('T', ' ', $_POST['data_hora']);
$dados = [$_POST['medico_id'], $_POST['paciente_id'], $dataHora];

// A edição usa o ID existente e o cadastro gera um novo.
if (isset($_POST['id'])) {
    $comando = $pdo->prepare('UPDATE consultas SET medico_id = ?, paciente_id = ?, data_hora = ? WHERE id = ?');
    $dados[] = $_POST['id'];
} else {
    $comando = $pdo->prepare('INSERT INTO consultas (medico_id, paciente_id, data_hora) VALUES (?, ?, ?)');
}
$comando->execute($dados);
header('Location: /consulta/');
exit;
```

### `php/consulta/buscar.php`

A tela de detalhes e a exportação incluem este arquivo para buscar a mesma consulta e conferir o acesso.

```php
<?php
require '../verificar_login.php';

$comando = $pdo->prepare(
    'SELECT c.*, p.nome AS paciente, m.nome AS medico FROM consultas c
     JOIN pacientes p ON p.id = c.paciente_id
     JOIN medicos m ON m.id = c.medico_id WHERE c.id = ?'
);
$comando->execute([$_GET['id'] ?? 0]);
$consulta = $comando->fetch();

// Médico e paciente só abrem consultas ligadas à sua conta.
$id = $_SESSION['id'];
$perfil = $_SESSION['perfil'];
if (!$consulta
    || ($perfil === 'medico' && $consulta['medico_id'] != $id)
    || ($perfil === 'paciente' && $consulta['paciente_id'] != $id)) {
    http_response_code(404);
    exit('Consulta não encontrada.');
}

$dataHora = date('d/m/Y H:i', strtotime($consulta['data_hora']));
```

### `php/consulta/detalhes.php`

```php
<?php
require './buscar.php';

// A consulta já foi carregada com a permissão conferida.
$titulo = 'Consulta #' . $consulta['id'];
require '../layout/cabecalho.php';
?>
<p>Paciente: <?= texto($consulta['paciente']) ?></p>
<p>Médico: <?= texto($consulta['medico']) ?></p>
<p>Data e hora: <?= $dataHora ?></p>
<?php if ($perfil === 'paciente'): ?>
    <h2 class="font-bold">Anotações</h2>
    <p class="whitespace-pre-wrap"><?= texto($consulta['anotacoes'] ?? 'Nenhuma anotação.') ?></p>
<?php else: ?>
    <form method="post" action="anotar.php">
        <input type="hidden" name="id" value="<?= $consulta['id'] ?>">
        <p><label>Anotações<br>
            <textarea name="anotacoes" rows="4" class="border w-full"><?= texto($consulta['anotacoes'] ?? '') ?></textarea>
        </label></p>
        <button class="border px-2">Salvar anotações</button>
    </form>
<?php endif; ?>
<p><a href="pdf.php?id=<?= $consulta['id'] ?>" class="underline">Exportar PDF</a></p>
<?php if ($perfil === 'secretario'): ?>
    <p><a href="form.php?id=<?= $consulta['id'] ?>" class="underline">Editar agendamento</a></p>
    <form method="post" action="excluir.php">
        <input type="hidden" name="id" value="<?= $consulta['id'] ?>">
        <button class="border px-2">Excluir consulta</button>
    </form>
<?php endif; ?>
<p><a href="/consulta/" class="underline">Voltar</a></p>
<?php require '../layout/rodape.php'; ?>
```

### `php/consulta/anotar.php`

A action altera apenas `anotacoes`. Quando é um médico que envia o formulário, o `WHERE` exige o ID desse médico na consulta.

```php
<?php
require '../verificar_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
// O paciente pode ler as anotações.
if ($_SESSION['perfil'] === 'paciente') {
    http_response_code(403);
    exit('O paciente pode apenas ler as anotações.');
}

$id = (int) $_POST['id'];
$sql = 'UPDATE consultas SET anotacoes = ? WHERE id = ?';
$dados = [$_POST['anotacoes'], $id];
// O médico só altera anotações dos seus atendimentos.
if ($_SESSION['perfil'] === 'medico') {
    $sql .= ' AND medico_id = ?';
    $dados[] = $_SESSION['id'];
}
$comando = $pdo->prepare($sql);
$comando->execute($dados);
header('Location: detalhes.php?id=' . $id);
exit;
```

### `php/consulta/excluir.php`

```php
<?php
require '../secretario.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// Apaga o atendimento indicado pelo formulário.
$comando = $pdo->prepare('DELETE FROM consultas WHERE id = ?');
$comando->execute([$_POST['id']]);
header('Location: /consulta/');
exit;
```

## 7. Exportar a consulta em PDF

No CMD, na pasta do projeto, instale o Dompdf. O Composer cria a pasta `vendor/` e os arquivos que registram as dependências. [Dompdf](https://github.com/dompdf/dompdf)

```bat
composer require dompdf/dompdf
```

### `php/consulta/pdf.php`

O bloco `<<<HTML` cria uma string com o conteúdo da consulta. O Dompdf recebe essa string em `loadHtml()` e envia o PDF ao navegador. [Dompdf — exemplo básico](https://github.com/dompdf/dompdf#quick-start)

```php
<?php
require './buscar.php';
require '../../vendor/autoload.php';

$id = $consulta['id'];
$paciente = texto($consulta['paciente']);
$medico = texto($consulta['medico']);
$anotacoes = texto($consulta['anotacoes'] ?? 'Nenhuma anotação.');

// Monta o HTML que será convertido em PDF.
$html = <<<HTML
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <style>body { font-family: DejaVu Sans, sans-serif; }</style>
</head>
<body>
    <h1>Consulta #$id</h1>
    <p>Paciente: $paciente</p>
    <p>Médico: $medico</p>
    <p>Data e hora: $dataHora</p>
    <h2>Anotações</h2>
    <p style="white-space: pre-wrap">$anotacoes</p>
</body>
</html>
HTML;

// Gera e envia o PDF para download.
$pdf = new Dompdf\Dompdf();
$pdf->loadHtml($html, 'UTF-8');
$pdf->setPaper('A4');
$pdf->render();
$pdf->stream('consulta-' . $id . '.pdf');
```

## 8. Testar no navegador

Na raiz do projeto, inicie o PHP. A opção `display_startup_errors=0` deixa o sistema mostrar sua própria mensagem quando um envio ultrapassa o limite. Se a porta `8013` estiver em uso, escolha outra no comando e no endereço. [Abrir a clínica](http://localhost:8013/)

```bat
php -d display_startup_errors=0 -S localhost:8013 -t php
```

1. Entre como **Secretário**, com usuário `secretario` e senha `clinica123`.
2. Cadastre dois médicos e dois pacientes fictícios. Escolha uma senha para cada cadastro e use logins diferentes dentro de cada perfil. Cadastre um paciente sem foto e, depois, envie um JPG de até 2 MB na edição.
3. Agende duas consultas para o mesmo par médico–paciente, em horários diferentes. Abra as duas e confira os IDs no título. Agende uma terceira consulta para o outro médico e o outro paciente.
4. Clique em **Sair** e entre como o médico das duas primeiras consultas. Abra uma delas, salve uma anotação fictícia e baixe o PDF. Confira os nomes, o horário e a anotação no arquivo.
5. Entre como o paciente desse atendimento. Confira a anotação e baixe o PDF. Entre como o outro paciente e abra os mesmos endereços de detalhes e PDF. A resposta esperada é **Consulta não encontrada**.
6. Volte ao secretário, edite o horário de uma consulta e exclua os registros de teste. Para excluir um médico ou paciente, remova primeiro as consultas ligadas ao cadastro.

Pressione `Ctrl+C` no CMD do servidor para encerrar.

## Observações

Use somente dados e imagens fictícios neste exercício local. Se usar Git no seu projeto, crie `.gitignore` na raiz para deixar fora as dependências instaladas e as fotos enviadas. Use dados de conexão próprios do seu ambiente ao rodar o projeto.

```text
/vendor/
/php/paciente/fotos/
```
