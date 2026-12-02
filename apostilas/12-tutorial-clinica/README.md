# Tutorial passo a passo — Clínica médica com PHP e MySQL

Você vai praticar o conteúdo das apostilas: [sessões e autenticação (08)](../08-sessoes-autenticacao/), [relacionamento N–N (09)](../09-relacionamentos-n-n/), [upload de arquivos (10)](../10-upload-arquivos/) e [Composer e Dompdf (11)](../11-composer/).

A secretária cadastra médicos e pacientes e gerencia os agendamentos. Cada médico vê as próprias consultas e registra anotações. Cada paciente lê os detalhes das próprias consultas. Os três perfis podem exportar em PDF as consultas que conseguem abrir.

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

CREATE TABLE secretarias (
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

Informe a senha do MySQL e execute o SQL no prompt `mysql>`. `SHOW TABLES` deve listar as quatro tabelas.

```sql
SOURCE banco.sql;
SHOW TABLES;
EXIT;
```

No CMD, gere o hash da senha fictícia da secretária.

```bat
php -r "echo password_hash('clinica123', PASSWORD_DEFAULT), PHP_EOL;"
```

Copie a linha que o PHP imprimiu. Entre novamente no MySQL com `mysql -u root -p`, troque `COLE_O_HASH_AQUI` pelo hash copiado e execute.

```sql
USE clinica_web1_basica;
INSERT INTO secretarias (login, senha) VALUES ('secretaria', 'COLE_O_HASH_AQUI');
EXIT;
```

### `php/conexao.php`

Troque `SUA_SENHA` pela senha do seu MySQL. Ajuste o usuário e a porta se a sua instalação usar outros valores.

```php
<?php
$dbname = 'clinica_web1_basica';
$usuario = 'root';
$senha = 'SUA_SENHA';
$porta = 3306;

$pdo = new PDO(
    "mysql:host=127.0.0.1;port=$porta;dbname=$dbname;charset=utf8mb4",
    $usuario,
    $senha
);
```

## 3. Montar o login e o layout

O formulário envia usuário, senha e perfil. O perfil indica em qual tabela buscar a conta. A página confere a senha com `password_verify()` e guarda o ID e o perfil na sessão.

### `php/index.php`

```php
<?php
session_name('clinica_web1_basica');
session_start();

if (isset($_SESSION['id'])) {
    header('Location: /consulta/');
    exit;
}

$erro = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/conexao.php';

    $tabelas = ['secretaria' => 'secretarias', 'medico' => 'medicos', 'paciente' => 'pacientes'];
    $perfil = $_POST['perfil'];
    $tabela = $tabelas[$perfil] ?? null;

    if ($tabela) {
        $comando = $pdo->prepare("SELECT id, senha FROM $tabela WHERE login = ?");
        $comando->execute([$_POST['login']]);
        $conta = $comando->fetch();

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
require __DIR__ . '/layout/cabecalho.php';
?>
<?php if ($erro): ?>
    <p role="alert">Usuário ou senha incorretos.</p>
<?php endif; ?>
<form method="post">
    <p><label>Perfil
        <select name="perfil" class="border">
            <option value="secretaria">Secretária</option>
            <option value="medico">Médico</option>
            <option value="paciente">Paciente</option>
        </select>
    </label></p>
    <p><label>Usuário <input name="login" class="border" required></label></p>
    <p><label>Senha <input type="password" name="senha" class="border" required></label></p>
    <button class="border px-2">Entrar</button>
</form>
<?php require __DIR__ . '/layout/rodape.php'; ?>
```

### `php/verificar_login.php`

Inclua este arquivo nas telas e nas actions que exigem login.

```php
<?php
session_name('clinica_web1_basica');
session_start();

if (!isset($_SESSION['id'])) {
    header('Location: /');
    exit;
}
```

### `php/secretaria.php`

Use este arquivo onde só a secretária pode entrar. Ele também protege as actions abertas por URL direta.

```php
<?php
require __DIR__ . '/verificar_login.php';

if ($_SESSION['perfil'] !== 'secretaria') {
    http_response_code(403);
    exit('Acesso restrito à secretária.');
}
```

### `php/sair.php`

```php
<?php
require __DIR__ . '/verificar_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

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
    <title><?= htmlspecialchars($titulo) ?> · Clínica médica</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="mx-auto max-w-3xl p-4">
    <header class="mb-4 border-b">
        <p class="font-bold">Clínica médica</p>
        <?php if (isset($_SESSION['id'])): ?>
            <nav aria-label="Menu principal" class="flex flex-wrap gap-4">
                <a href="/consulta/" class="underline">Consultas</a>
                <?php if ($_SESSION['perfil'] === 'secretaria'): ?>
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
        <h1 class="text-xl font-bold"><?= htmlspecialchars($titulo) ?></h1>
```

### `php/layout/rodape.php`

```php
</main>
</body>
</html>
```

## 4. Cadastrar médicos

A secretária preenche o cadastro e cria o login no mesmo formulário. Ao editar, altera os dados do médico. O banco guarda a senha com `password_hash()` no cadastro.

### `php/medico/index.php`

```php
<?php
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

$registros = $pdo->query('SELECT id, nome, crm FROM medicos ORDER BY nome')->fetchAll();
$titulo = 'Médicos';
require __DIR__ . '/../layout/cabecalho.php';
?>
<p><a href="form.php" class="underline">Cadastrar médico</a></p>
<ul>
    <?php foreach ($registros as $registro): ?>
        <li>
            <a href="detalhes.php?id=<?= $registro['id'] ?>" class="underline"><?= htmlspecialchars($registro['nome']) ?></a>
            · <?= htmlspecialchars($registro['crm']) ?>
        </li>
    <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/../layout/rodape.php'; ?>
```

### `php/medico/form.php`

O campo oculto `id` é enviado só na edição. A action usa esse campo para decidir entre `INSERT` e `UPDATE`.

```php
<?php
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

$registro = null;
if (isset($_GET['id'])) {
    $comando = $pdo->prepare('SELECT * FROM medicos WHERE id = ?');
    $comando->execute([$_GET['id']]);
    $registro = $comando->fetch();
    if (!$registro) {
        http_response_code(404);
        exit('Cadastro não encontrado.');
    }
}

$titulo = $registro ? 'Editar médico' : 'Cadastrar médico';
require __DIR__ . '/../layout/cabecalho.php';
?>
<form method="post" action="salvar.php" class="space-y-2">
    <?php if ($registro): ?>
        <input type="hidden" name="id" value="<?= $registro['id'] ?>">
    <?php endif; ?>
    <p><label>Nome <input name="nome" class="border" value="<?= htmlspecialchars($registro['nome'] ?? '') ?>" required></label></p>
    <p><label>CRM <input name="crm" class="border" value="<?= htmlspecialchars($registro['crm'] ?? '') ?>" required></label></p>
    <p><label>Especialidade <input name="especialidade" class="border" value="<?= htmlspecialchars($registro['especialidade'] ?? '') ?>" required></label></p>
    <?php if (!$registro): ?>
        <p><label>Usuário <input name="login" class="border" required></label></p>
        <p><label>Senha <input type="password" name="senha" class="border" required></label></p>
    <?php endif; ?>
    <button class="border px-2">Salvar</button>
    <a href="/medico/" class="underline">Voltar</a>
</form>
<?php require __DIR__ . '/../layout/rodape.php'; ?>
```

### `php/medico/salvar.php`

```php
<?php
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

if (isset($_POST['id'])) {
    $comando = $pdo->prepare('UPDATE medicos SET nome = ?, crm = ?, especialidade = ? WHERE id = ?');
    $comando->execute([$_POST['nome'], $_POST['crm'], $_POST['especialidade'], $_POST['id']]);
} else {
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $comando = $pdo->prepare('INSERT INTO medicos (nome, crm, especialidade, login, senha) VALUES (?, ?, ?, ?, ?)');
    $comando->execute([$_POST['nome'], $_POST['crm'], $_POST['especialidade'], $_POST['login'], $senha]);
}

header('Location: /medico/');
exit;
```

### `php/medico/detalhes.php`

```php
<?php
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

$comando = $pdo->prepare('SELECT * FROM medicos WHERE id = ?');
$comando->execute([$_GET['id']]);
$registro = $comando->fetch();

if (!$registro) {
    http_response_code(404);
    exit('Cadastro não encontrado.');
}

$titulo = $registro['nome'];
require __DIR__ . '/../layout/cabecalho.php';
?>
<p>CRM: <?= htmlspecialchars($registro['crm']) ?></p>
<p>Especialidade: <?= htmlspecialchars($registro['especialidade']) ?></p>
<p><a href="form.php?id=<?= $registro['id'] ?>" class="underline">Editar médico</a></p>
<form method="post" action="excluir.php">
    <input type="hidden" name="id" value="<?= $registro['id'] ?>">
    <button class="border px-2">Excluir médico</button>
</form>
<p><a href="/medico/" class="underline">Voltar</a></p>
<?php require __DIR__ . '/../layout/rodape.php'; ?>
```

### `php/medico/excluir.php`

```php
<?php
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

try {
    $comando = $pdo->prepare('DELETE FROM medicos WHERE id = ?');
    $comando->execute([$_POST['id']]);
} catch (PDOException $erro) {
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
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

$registros = $pdo->query('SELECT id, nome, telefone FROM pacientes ORDER BY nome')->fetchAll();
$titulo = 'Pacientes';
require __DIR__ . '/../layout/cabecalho.php';
?>
<p><a href="form.php" class="underline">Cadastrar paciente</a></p>
<ul>
    <?php foreach ($registros as $registro): ?>
        <li>
            <a href="detalhes.php?id=<?= $registro['id'] ?>" class="underline"><?= htmlspecialchars($registro['nome']) ?></a>
            · <?= htmlspecialchars($registro['telefone']) ?>
        </li>
    <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/../layout/rodape.php'; ?>
```

### `php/paciente/form.php`

O campo oculto `id` é enviado só na edição. A action usa esse campo para decidir entre `INSERT` e `UPDATE`.

```php
<?php
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

$registro = null;
if (isset($_GET['id'])) {
    $comando = $pdo->prepare('SELECT * FROM pacientes WHERE id = ?');
    $comando->execute([$_GET['id']]);
    $registro = $comando->fetch();
    if (!$registro) {
        http_response_code(404);
        exit('Cadastro não encontrado.');
    }
}

$titulo = $registro ? 'Editar paciente' : 'Cadastrar paciente';
require __DIR__ . '/../layout/cabecalho.php';
?>
<form method="post" action="salvar.php" enctype="multipart/form-data" class="space-y-2">
    <?php if ($registro): ?>
        <input type="hidden" name="id" value="<?= $registro['id'] ?>">
    <?php endif; ?>
    <p><label>Nome <input name="nome" class="border" value="<?= htmlspecialchars($registro['nome'] ?? '') ?>" required></label></p>
    <p><label>Telefone <input name="telefone" class="border" value="<?= htmlspecialchars($registro['telefone'] ?? '') ?>" required></label></p>
    <p><label>Foto (JPG) <input type="file" name="foto" accept="image/jpeg" class="border"></label></p>
    <?php if (!$registro): ?>
        <p><label>Usuário <input name="login" class="border" required></label></p>
        <p><label>Senha <input type="password" name="senha" class="border" required></label></p>
    <?php endif; ?>
    <button class="border px-2">Salvar</button>
    <a href="/paciente/" class="underline">Voltar</a>
</form>
<?php require __DIR__ . '/../layout/rodape.php'; ?>
```

### `php/paciente/salvar.php`

A action usa `move_uploaded_file()` para guardar o JPG. Sem foto nova, o `UPDATE` reaproveita o caminho atual. Ao trocar a foto, o arquivo antigo é removido depois de gravar o novo caminho.

```php
<?php
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$id = $_POST['id'] ?? null;
$fotoAnterior = null;
if ($id !== null) {
    $comando = $pdo->prepare('SELECT foto_caminho FROM pacientes WHERE id = ?');
    $comando->execute([$id]);
    $paciente = $comando->fetch();
    if (!$paciente) {
        http_response_code(404);
        exit('Paciente não encontrado.');
    }
    $fotoAnterior = $paciente['foto_caminho'];
}

$novaFoto = null;
$foto = $_FILES['foto'] ?? null;
if ($foto && $foto['error'] !== UPLOAD_ERR_NO_FILE) {
    $imagem = $foto['error'] === UPLOAD_ERR_OK ? @getimagesize($foto['tmp_name']) : false;
    if (($imagem[2] ?? null) !== IMAGETYPE_JPEG) {
        http_response_code(400);
        exit('Envie uma imagem JPG.');
    }
    $novaFoto = 'paciente/fotos/' . bin2hex(random_bytes(8)) . '.jpg';
    if (!move_uploaded_file($foto['tmp_name'], __DIR__ . '/../' . $novaFoto)) {
        http_response_code(500);
        exit('Não foi possível salvar a foto.');
    }
}

try {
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
        unlink(__DIR__ . '/../' . $novaFoto);
    }
    throw $erro;
}

if ($novaFoto !== null && $fotoAnterior !== null) {
    unlink(__DIR__ . '/../' . $fotoAnterior);
}

header('Location: /paciente/');
exit;
```

### `php/paciente/detalhes.php`

```php
<?php
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

$comando = $pdo->prepare('SELECT * FROM pacientes WHERE id = ?');
$comando->execute([$_GET['id']]);
$registro = $comando->fetch();

if (!$registro) {
    http_response_code(404);
    exit('Cadastro não encontrado.');
}

$titulo = $registro['nome'];
require __DIR__ . '/../layout/cabecalho.php';
?>
<p>Telefone: <?= htmlspecialchars($registro['telefone']) ?></p>
<?php if ($registro['foto_caminho']): ?>
    <img src="/<?= htmlspecialchars($registro['foto_caminho']) ?>" width="120" alt="Foto do paciente">
<?php elseif (is_file(__DIR__ . '/foto-padrao.jpg')): ?>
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
<?php require __DIR__ . '/../layout/rodape.php'; ?>
```

### `php/paciente/excluir.php`

```php
<?php
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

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

if ($caminho) {
    unlink(__DIR__ . '/../' . $caminho);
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
require __DIR__ . '/../verificar_login.php';
require __DIR__ . '/../conexao.php';

$sql = 'SELECT c.id, c.data_hora, p.nome AS paciente, m.nome AS medico
        FROM consultas c
        JOIN pacientes p ON p.id = c.paciente_id
        JOIN medicos m ON m.id = c.medico_id';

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
$titulo = $_SESSION['perfil'] === 'secretaria' ? 'Consultas' : 'Minhas consultas';
require __DIR__ . '/../layout/cabecalho.php';
?>
<?php if ($_SESSION['perfil'] === 'secretaria'): ?>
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
            · <?= htmlspecialchars($consulta['paciente']) ?> · <?= htmlspecialchars($consulta['medico']) ?>
        </li>
    <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/../layout/rodape.php'; ?>
```

### `php/consulta/form.php`

```php
<?php
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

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

$medicos = $pdo->query('SELECT id, nome FROM medicos ORDER BY nome')->fetchAll();
$pacientes = $pdo->query('SELECT id, nome FROM pacientes ORDER BY nome')->fetchAll();
$dataHora = $consulta ? date('Y-m-d\TH:i', strtotime($consulta['data_hora'])) : '';
$titulo = $consulta ? 'Editar agendamento' : 'Agendar consulta';
require __DIR__ . '/../layout/cabecalho.php';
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
                        <?= htmlspecialchars($medico['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label></p>
        <p><label>Paciente
            <select name="paciente_id" class="border" required>
                <option value="">Selecione</option>
                <?php foreach ($pacientes as $paciente): ?>
                    <option value="<?= $paciente['id'] ?>" <?= $paciente['id'] == ($consulta['paciente_id'] ?? null) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($paciente['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label></p>
        <p><label>Data e hora <input type="datetime-local" name="data_hora" class="border" value="<?= $dataHora ?>" required></label></p>
        <button class="border px-2">Salvar</button>
    </form>
<?php endif; ?>
<p><a href="/consulta/" class="underline">Voltar</a></p>
<?php require __DIR__ . '/../layout/rodape.php'; ?>
```

### `php/consulta/salvar.php`

```php
<?php
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$dataHora = str_replace('T', ' ', $_POST['data_hora']);
$dados = [$_POST['medico_id'], $_POST['paciente_id'], $dataHora];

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
require __DIR__ . '/../verificar_login.php';
require __DIR__ . '/../conexao.php';

$comando = $pdo->prepare(
    'SELECT c.*, p.nome AS paciente, m.nome AS medico FROM consultas c
     JOIN pacientes p ON p.id = c.paciente_id
     JOIN medicos m ON m.id = c.medico_id WHERE c.id = ?'
);
$comando->execute([$_GET['id'] ?? 0]);
$consulta = $comando->fetch();

$id = $_SESSION['id'];
$perfil = $_SESSION['perfil'];
if (!$consulta
    || ($perfil === 'medico' && $consulta['medico_id'] != $id)
    || ($perfil === 'paciente' && $consulta['paciente_id'] != $id)) {
    http_response_code(404);
    exit('Consulta não encontrada.');
}
```

### `php/consulta/detalhes.php`

```php
<?php
require __DIR__ . '/buscar.php';

$titulo = 'Consulta #' . $consulta['id'];
require __DIR__ . '/../layout/cabecalho.php';
?>
<p>Paciente: <?= htmlspecialchars($consulta['paciente']) ?></p>
<p>Médico: <?= htmlspecialchars($consulta['medico']) ?></p>
<p>Data e hora: <?= date('d/m/Y H:i', strtotime($consulta['data_hora'])) ?></p>
<?php if ($_SESSION['perfil'] === 'paciente'): ?>
    <h2 class="font-bold">Anotações</h2>
    <p><?= nl2br(htmlspecialchars($consulta['anotacoes'] ?? 'Nenhuma anotação.')) ?></p>
<?php else: ?>
    <form method="post" action="anotar.php">
        <input type="hidden" name="id" value="<?= $consulta['id'] ?>">
        <p><label>Anotações<br>
            <textarea name="anotacoes" rows="4" class="border w-full"><?= htmlspecialchars($consulta['anotacoes'] ?? '') ?></textarea>
        </label></p>
        <button class="border px-2">Salvar anotações</button>
    </form>
<?php endif; ?>
<p><a href="pdf.php?id=<?= $consulta['id'] ?>" class="underline">Exportar PDF</a></p>
<?php if ($_SESSION['perfil'] === 'secretaria'): ?>
    <p><a href="form.php?id=<?= $consulta['id'] ?>" class="underline">Editar agendamento</a></p>
    <form method="post" action="excluir.php">
        <input type="hidden" name="id" value="<?= $consulta['id'] ?>">
        <button class="border px-2">Excluir consulta</button>
    </form>
<?php endif; ?>
<p><a href="/consulta/" class="underline">Voltar</a></p>
<?php require __DIR__ . '/../layout/rodape.php'; ?>
```

### `php/consulta/anotar.php`

A action altera apenas `anotacoes`. Quando é um médico que envia o formulário, o `WHERE` exige o ID desse médico na consulta.

```php
<?php
require __DIR__ . '/../verificar_login.php';
require __DIR__ . '/../conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
if ($_SESSION['perfil'] === 'paciente') {
    http_response_code(403);
    exit('O paciente pode apenas ler as anotações.');
}

$id = (int) $_POST['id'];
$sql = 'UPDATE consultas SET anotacoes = ? WHERE id = ?';
$dados = [$_POST['anotacoes'], $id];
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
require __DIR__ . '/../secretaria.php';
require __DIR__ . '/../conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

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

`ob_start()` guarda o HTML da consulta, e `ob_get_clean()` o entrega ao Dompdf.

```php
<?php
require __DIR__ . '/buscar.php';
require __DIR__ . '/../../vendor/autoload.php';

ob_start();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <style>body { font-family: DejaVu Sans, sans-serif; }</style>
</head>
<body>
    <h1>Consulta #<?= $consulta['id'] ?></h1>
    <p>Paciente: <?= htmlspecialchars($consulta['paciente']) ?></p>
    <p>Médico: <?= htmlspecialchars($consulta['medico']) ?></p>
    <p>Data e hora: <?= date('d/m/Y H:i', strtotime($consulta['data_hora'])) ?></p>
    <h2>Anotações</h2>
    <p><?= nl2br(htmlspecialchars($consulta['anotacoes'] ?? 'Nenhuma anotação.')) ?></p>
</body>
</html>
<?php
$pdf = new Dompdf\Dompdf();
$pdf->loadHtml(ob_get_clean(), 'UTF-8');
$pdf->setPaper('A4');
$pdf->render();
$pdf->stream('consulta-' . $consulta['id'] . '.pdf');
```

## 8. Testar no navegador

Na raiz do projeto, inicie o PHP. Deixe o CMD do servidor aberto. [Abrir a clínica](http://localhost:8013/)

```bat
php -S localhost:8013 -t php
```

1. Entre como **Secretária**, com usuário `secretaria` e senha `clinica123`.
2. Cadastre dois médicos e dois pacientes fictícios. Escolha um usuário e uma senha para cada um. Cadastre um paciente sem foto e, depois, envie um JPG na edição.
3. Agende duas consultas para o mesmo par médico–paciente, em horários diferentes. Abra as duas e confira os IDs no título. Agende uma terceira consulta para o outro médico e o outro paciente.
4. Clique em **Sair** e entre como o médico das duas primeiras consultas. Abra uma delas, salve uma anotação fictícia e baixe o PDF. Confira os nomes, o horário e a anotação no arquivo.
5. Entre como o paciente desse atendimento. Confira a anotação e baixe o PDF. Entre como o outro paciente e abra os mesmos endereços de detalhes e PDF. A resposta esperada é **Consulta não encontrada**.
6. Volte à secretária, edite o horário de uma consulta e exclua os registros de teste. Para excluir um médico ou paciente, remova primeiro as consultas ligadas ao cadastro.

Pressione `Ctrl+C` no CMD do servidor para encerrar.

## Observações

Use somente dados e imagens fictícios neste exercício local. Se usar Git no seu projeto, crie `.gitignore` na raiz para deixar fora as dependências instaladas e as fotos enviadas. Use dados de conexão próprios do seu ambiente ao rodar o projeto.

```text
/vendor/
/php/paciente/fotos/
```
