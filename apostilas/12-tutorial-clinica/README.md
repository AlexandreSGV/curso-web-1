# Tutorial passo a passo — Clínica médica com PHP e MySQL

Você vai montar um sistema em que a secretária cadastra pacientes e médicos e agenda consultas. Cada médico vê os próprios atendimentos e escreve anotações. Cada paciente consulta os próprios agendamentos. Quem pode abrir uma consulta também pode baixar seu PDF.

O projeto usa PHP puro, PDO e MySQL. Ele reúne [sessões e autenticação (08)](../08-sessoes-autenticacao/), [relacionamento N–N (09)](../09-relacionamentos-n-n/), [upload de arquivos (10)](../10-upload-arquivos/) e [Composer e Dompdf (11)](../11-composer/). Use nomes, fotos e anotações fictícios durante a prática.

| Perfil | O que pode fazer |
| --- | --- |
| Secretária | Cadastrar, listar, ver, editar e excluir pacientes, médicos e consultas. Também pode registrar anotações e exportar PDFs. |
| Médico | Listar e abrir as consultas em que é o médico, salvar as anotações dessas consultas e exportá-las em PDF. |
| Paciente | Listar e abrir as próprias consultas, ler as anotações e exportar o PDF. |

## 1. Preparar a pasta do projeto

Abra o **CMD** na raiz do repositório e entre na pasta do tutorial. Você precisa do PHP com `pdo_mysql`, `dom` e `mbstring`, do Composer e do MySQL em execução. [Ambiente do Web 1 no Windows](../../apoio/ambiente-web1-windows/) · [Instalação do Composer no Windows](../11-composer/#3-instalar-o-composer-no-windows)

```bat
cd apostilas\12-tutorial-clinica
code .
```

Para montar uma cópia do zero, crie uma pasta com `mkdir clinica`, entre nela com `cd clinica` e abra o VS Code com `code .`. Crie os arquivos na ordem dos passos, usando o conteúdo completo dos arquivos vinculados. Use UTF-8 para manter os acentos. Se você já abriu a pasta do repositório, os arquivos estão prontos para acompanhar os passos e rodar o exemplo.

| Pasta | Conteúdo |
| --- | --- |
| `banco/` | SQL de criação das tabelas, script de carga e retratos de teste. |
| `config/` | Conexão PDO com o MySQL. |
| `php/` | Sessão, funções e layout reutilizados pelas telas. |
| `public/` | Páginas, formulários e ações que o navegador pode acessar. |
| `storage/pacientes/` | Fotos copiadas pela carga ou recebidas pelos formulários. O PHP cria a pasta. |

## 2. Criar e popular o banco

Crie o banco `clinica_web1` com quatro tabelas. `usuarios` guarda o login, o hash da senha e o perfil. O `id` gerado em `usuarios` também identifica o cadastro em `pacientes` ou `medicos`. Assim, o `id` da conta permite encontrar as consultas da pessoa que entrou. A conta da secretária é criada pela carga inicial. [banco/estrutura.sql](banco/estrutura.sql)

Um paciente pode consultar vários médicos, e um médico pode atender vários pacientes. Cada linha de `consultas` liga **um paciente a um médico em um atendimento**. O mesmo par pode aparecer em horários diferentes, então a chave primária é `consultas.id`. As duas chaves estrangeiras indicam quem participou. `data_hora` e `anotacoes` são dados de cada atendimento.

```sql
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

No CMD, abra o cliente do MySQL na pasta do projeto e digite a senha quando ela for solicitada.

```bat
mysql -u root -p --default-character-set=utf8mb4
```

No prompt `mysql>`, execute o arquivo SQL, confira as tabelas e saia do cliente.

```sql
SOURCE banco/estrutura.sql;
SHOW TABLES;
EXIT;
```

A conexão usa `127.0.0.1`, porta `3306`, usuário `root` e senha `root` como valores de exemplo. Se a sua instalação for diferente, crie `config/conexao.local.php` com os dados do seu MySQL. [config/conexao.php](config/conexao.php)

```php
<?php
return ['porta' => 3306, 'usuario' => 'seu_usuario', 'senha' => 'sua_senha'];
```

Prepare o script de carga, as funções de conta e foto e os dois retratos. O script cadastra os usuários com `password_hash()`, copia as fotos para `storage/pacientes/` e agenda quatro consultas. Execute a carga com o banco vazio. [banco/popular.php](banco/popular.php) · [php/contas.php](php/contas.php) · [php/fotos.php](php/fotos.php) · [banco/fotos/](banco/fotos/)

```bat
php banco\popular.php
```

Ana Lima tem dois atendimentos com Clara Costa, em dias diferentes. Ela também tem um com Paulo Reis. Clara atende ainda Bruno Melo. Confira os pares com o SQL abaixo no cliente do MySQL.

```sql
USE clinica_web1;
SELECT medico_id, paciente_id, COUNT(*) AS quantidade
FROM consultas
GROUP BY medico_id, paciente_id;
```

## 3. Preparar o login e o layout

Crie as funções comuns e o arquivo que inicia a sessão. `inicio.php` abre a conexão e usa `$_SESSION['usuario_id']` para buscar a conta e seu perfil. No início de cada tela protegida, chame `exigir_login()` ou `exigir_perfil('secretaria')`. Os formulários POST enviam um token da sessão, conferido por `exigir_post()`. [php/funcoes.php](php/funcoes.php) · [php/inicio.php](php/inicio.php)

Prepare o cabeçalho e o fim do layout. Cada página define `$titulo` e inclui os dois arquivos ao redor de seu conteúdo. O cabeçalho carrega Tailwind pelo CDN e mostra os links de **Pacientes** e **Médicos** à secretária. As páginas e ações também verificam a permissão em PHP. [Cabeçalho](php/layout/cabecalho.php) · [Rodapé](php/layout/rodape.php) · [Tailwind Play CDN](https://tailwindcss.com/docs/installation/play-cdn)

Na tela de login, o formulário envia usuário e senha por POST. Busque a conta pelo login, confira a senha com `password_verify()` e guarde o `id` na sessão. A página inicial encaminha o visitante para o login ou para a agenda. O botão **Sair** encerra a sessão. [Página inicial](public/index.php) · [Login](public/login.php) · [Logout](public/sair.php)

## 4. Cadastrar médicos e pacientes com seus acessos

Monte primeiro o cadastro de médicos. A lista e os detalhes buscam os dados por GET. O mesmo formulário serve para cadastrar e editar. A ação lê o `id` recebido para decidir entre `INSERT` e `UPDATE`. A exclusão usa POST. [Função de busca](php/medicos.php) · [Listagem](public/medicos/index.php) · [Detalhes](public/medicos/detalhes.php) · [Formulário](public/medicos/form.php) · [Salvar](public/medicos/salvar.php) · [Excluir](public/medicos/excluir.php)

Nos formulários de médico e paciente, a secretária preenche os dados do cadastro e os do login. No cadastro, a ação insere primeiro a conta e obtém o `id` com `lastInsertId()`. Em seguida, usa esse mesmo `id` para inserir o médico ou paciente. Uma transação confirma as duas gravações juntas. Na edição, a secretária pode deixar o campo **Nova senha** em branco para manter a senha atual. [php/contas.php](php/contas.php)

O cadastro de pacientes usa o mesmo fluxo e recebe também uma foto. Veja `enctype="multipart/form-data"` no formulário e o campo `foto` com `type="file"`. Na ação, o PHP lê `$_FILES['foto']`, valida JPG ou PNG de até 2 MB e move a imagem com `move_uploaded_file()`. [Função de busca](php/pacientes.php) · [Listagem](public/pacientes/index.php) · [Detalhes](public/pacientes/detalhes.php) · [Formulário](public/pacientes/form.php) · [Salvar](public/pacientes/salvar.php) · [Excluir](public/pacientes/excluir.php)

`pacientes.foto_caminho` guarda um caminho como `storage/pacientes/3f42...jpg`. A imagem fica fora de `public/`. A tela de detalhes abre a foto por uma página que consulta esse caminho no MySQL e verifica o acesso da secretária. Na edição, deixar o campo vazio mantém a foto atual. Quando uma nova foto é gravada, o PHP remove a anterior. [Funções de foto](php/fotos.php) · [Página que entrega a imagem](public/pacientes/foto.php)

Para remover um médico ou paciente que já tem agendamentos, exclua primeiro as suas consultas. A exclusão do cadastro também remove a conta de acesso e, para pacientes, a foto.

## 5. Agendar, listar e anotar consultas

No formulário de agendamento, os dois `<select>` mostram nomes e enviam os IDs do paciente e do médico. O campo `datetime-local` envia data e hora juntas. Ao salvar, o PHP prepara os valores para o `INSERT` ou `UPDATE` no MySQL. [Formulário](public/consultas/form.php) · [Salvar](public/consultas/salvar.php) · [Excluir](public/consultas/excluir.php)

Use `JOIN` para mostrar os nomes da consulta em vez dos números das chaves estrangeiras. A função `filtro_consultas()` acrescenta um `WHERE` conforme o perfil. O `?` recebe o ID da conta da sessão. A lista aplica esse filtro, e a tela de detalhes combina o mesmo filtro com o `id` da consulta recebido na URL. [Funções de consulta](php/consultas.php) · [Listagem](public/consultas/index.php) · [Detalhes](public/consultas/detalhes.php)

```php
return match ($usuario['perfil']) {
    'secretaria' => ['1 = 1', []],
    'medico' => ['c.medico_id = ?', [$usuario['id']]],
    'paciente' => ['c.paciente_id = ?', [$usuario['id']]],
};
```

Quando o médico salva as anotações, o `UPDATE` altera só a coluna `anotacoes` e inclui o ID do médico no `WHERE`. A secretária também pode escrever anotações. Para o paciente, o texto aparece para leitura na tela de detalhes. [Ação que salva as anotações](public/consultas/anotacoes.php)

## 6. Exportar a consulta em PDF

Na pasta do projeto, execute `composer install`. O Composer usa as versões de `composer.lock` e cria `vendor/autoload.php`. Se estiver montando do zero, pode copiar os dois arquivos do exemplo ou usar `composer require dompdf/dompdf` para gerar a configuração e instalar o pacote. [composer.json](composer.json) · [composer.lock](composer.lock)

```bat
composer install
```

O link **Exportar PDF** envia o ID da consulta. A página chama `buscar_consulta()` com o usuário da sessão, assim como a tela de detalhes. Depois, monta um HTML com paciente, médico, data, hora e anotações. `ob_get_clean()` devolve esse HTML para o Dompdf. [public/consultas/pdf.php](public/consultas/pdf.php) · [Dompdf](https://github.com/dompdf/dompdf)

```php
$pdf = new Dompdf();
$pdf->loadHtml($html, 'UTF-8');
$pdf->setPaper('A4');
$pdf->render();
$pdf->stream('consulta-' . $id . '.pdf');
```

## 7. Iniciar e testar o sistema

Com o banco populado e o Composer instalado, rode o PHP no CMD. `-t public` diz ao servidor onde estão as páginas públicas. Mantenha esse terminal aberto e acesse a aplicação pelo navegador. [Abrir a clínica](http://localhost:8000/)

```bat
php -S localhost:8000 -t public
```

As contas abaixo usam a senha de demonstração `clinica123`. Clique em **Sair** antes de trocar de perfil ou use outro perfil do navegador para manter sessões separadas.

| Usuário | O que aparece ao entrar |
| --- | --- |
| `secretaria` | As quatro consultas e os menus **Pacientes** e **Médicos**. |
| `medico.clara` | Três consultas, incluindo os dois atendimentos de Ana com Clara. |
| `medico.paulo` | Uma consulta de Ana com Paulo. |
| `paciente.ana` | Três consultas de Ana, com Clara e Paulo. |
| `paciente.bruno` | Uma consulta de Bruno com Clara. |

1. **Secretária.** Cadastre um paciente fictício com uma foto e um médico fictício. Agende duas consultas para o mesmo par em horários diferentes. Abra as duas e compare os IDs. Edite o horário de uma delas.
2. **Foto.** Edite só o telefone do paciente que você criou e confira a foto nos detalhes. Envie outra foto e confirme que ela aparece no lugar da primeira. Tente também enviar um arquivo de texto para conferir a validação.
3. **Médico.** Entre como `medico.clara`. Abra o atendimento de Ana em 20/05/2030, salve uma anotação fictícia e abra o PDF. Confira os nomes, a data, a hora e a anotação.
4. **Paciente.** Entre como `paciente.ana` e confira a anotação e o PDF da própria consulta. Entre como `paciente.bruno` e abra as URLs de detalhes e PDF do atendimento de Ana. O resultado esperado é **Consulta não encontrada** nas duas URLs.
5. **Exclusão.** Volte à conta de secretária, apague as consultas que você criou e exclua o paciente e o médico de teste.

Para encerrar o servidor PHP, pressione `Ctrl+C` no terminal.

Os retratos de demonstração reaproveitam as ilustrações de Pablo Stanley no estilo Open Peeps usadas na Aula 10. [Origem das imagens](../10-upload-arquivos/exemplos/#origem-das-imagens)
