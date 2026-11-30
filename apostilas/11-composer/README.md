# PHP: dependências com Composer e exportação em PDF

Quando um sistema precisa gerar um PDF, enviar um e-mail ou chamar uma API, ele pode usar código pronto escrito para essa tarefa. Esse código costuma vir em um **pacote**. Um pacote que o projeto precisa para funcionar é uma **dependência**. Nesta aula, o sistema escolar usa o pacote Dompdf para gerar um PDF com os detalhes de uma turma.

## 1. O que um gerenciador de dependências faz?

Um pacote pode depender de outros. Por exemplo, o Dompdf usa uma biblioteca para ler fontes e outra para interpretar HTML. A aplicação pede o Dompdf, e o Composer encontra e instala também os pacotes de que ele precisa. [Composer — gerenciamento de dependências](https://getcomposer.org/doc/00-intro.md#dependency-management)

| Tarefa | Gerenciamento manual | Com um gerenciador de dependências |
| --- | --- | --- |
| Instalar | Você baixa os arquivos e verifica quais outros pacotes são necessários. | A ferramenta baixa o pacote, suas dependências e organiza os arquivos do projeto. |
| Escolher versões | Você confere se cada versão funciona com as demais. | A ferramenta escolhe versões que atendem aos requisitos declarados. |
| Rodar em outro computador | A equipe precisa repetir e acompanhar cada instalação. | A lista do projeto e o registro das versões permitem repetir a instalação por comando. |
| Atualizar | Você troca os arquivos e confere as dependências relacionadas. | A ferramenta calcula quais versões podem mudar e atualiza o registro do projeto. |

O Composer faz esse trabalho em projetos PHP. Outras linguagens têm ferramentas para tarefas parecidas.

| Linguagem | Ferramenta | Uso comum |
| --- | --- | --- |
| JavaScript | npm | Instalar os pacotes usados em projetos JavaScript. [Documentação do npm](https://docs.npmjs.com/about-npm/) |
| Python | pip | Instalar bibliotecas Python, geralmente a partir do PyPI. [Documentação do pip](https://pip.pypa.io/en/stable/getting-started/) |
| Java | Maven | Baixar as dependências e executar tarefas de construção do projeto. [Documentação do Maven](https://maven.apache.org/guides/introduction/introduction-to-dependency-mechanism.html) |
| Rust | Cargo | Resolver dependências e compilar o projeto. [Documentação do Cargo](https://doc.rust-lang.org/cargo/guide/dependencies.html) |

## 2. Onde encontrar pacotes PHP

O **Packagist** é o catálogo público que o Composer consulta por padrão. Pesquise **dompdf** no site e abra o pacote `dompdf/dompdf`. A página mostra para que ele serve, as versões disponíveis e os requisitos para usar cada versão. O nome tem duas partes, o identificador do fornecedor e o nome do pacote. [Packagist](https://packagist.org/) · [Dompdf no Packagist](https://packagist.org/packages/dompdf/dompdf)

| Pacote | Para que serve |
| --- | --- |
| [dompdf/dompdf](https://packagist.org/packages/dompdf/dompdf) | Gerar PDF a partir de HTML e CSS. |
| [phpmailer/phpmailer](https://packagist.org/packages/phpmailer/phpmailer) | Montar e enviar e-mails, inclusive via SMTP. |
| [guzzlehttp/guzzle](https://packagist.org/packages/guzzlehttp/guzzle) | Fazer requisições HTTP no PHP, por exemplo para consultar uma API. |
| [monolog/monolog](https://packagist.org/packages/monolog/monolog) | Registrar eventos e erros da aplicação em logs. |

## 3. Instalar o Composer no Windows

1. Abra o CMD e confira o PHP com `php -v`. O ambiente da disciplina mostra a instalação do PHP e a configuração do terminal. [Ambiente Web 1 no Windows](../../apoio/ambiente-web1-windows/)
2. Baixe e execute o instalador oficial. [Composer-Setup.exe](https://getcomposer.org/Composer-Setup.exe)
3. Quando o instalador pedir o executável do PHP, indique o caminho da sua instalação, como `C:\php\php.exe`.
4. Conclua a instalação, abra um novo CMD e confira se o comando abaixo mostra a versão do Composer. [Composer — instalação no Windows](https://getcomposer.org/doc/00-intro.md#installation-windows)

```bat
composer --version
```

O Dompdf usa as extensões `dom` e `mbstring` do PHP. Use `php -m` para ver as extensões ativas e `php --ini` para localizar o `php.ini`. Se precisar ativar `mbstring`, deixe a linha `extension=mbstring` ativa nesse arquivo. [Dompdf — requisitos](https://packagist.org/packages/dompdf/dompdf)

A extensão `zip` permite que o Composer extraia os pacotes ZIP usando o próprio PHP. Para ativá-la, use `extension=zip` no `php.ini`. [Composer — extração de arquivos ZIP](https://getcomposer.org/doc/articles/troubleshooting.md#zip-archives-are-not-unpacked-correctly)

## 4. Usar o Composer em um projeto

Abra o CMD na pasta do projeto, onde fica o `index.php` no sistema escolar. Para adicionar o Dompdf a um projeto, execute o comando abaixo. O Composer cria o `composer.json` se necessário, registra o pacote e instala os arquivos. [Composer — comando require](https://getcomposer.org/doc/03-cli.md#require)

```bat
composer require dompdf/dompdf
```

No exemplo desta aula, o `composer.json` fica assim. A regra `^3.1` permite versões a partir da 3.1, até antes da 4.0. [Composer — regras de versão](https://getcomposer.org/doc/articles/versions.md#caret-version-range-)

```json
{
    "require": {
        "dompdf/dompdf": "^3.1"
    }
}
```

| Arquivo ou pasta | O que guarda |
| --- | --- |
| `composer.json` | Os pacotes pedidos pelo projeto e as versões que ele aceita. |
| `composer.lock` | As versões exatas escolhidas para todos os pacotes, inclusive os usados por outras dependências. |
| `vendor/` | Os arquivos dos pacotes instalados e o `vendor/autoload.php`, que carrega as classes quando o PHP precisa delas. |

O Git guarda `composer.json` e `composer.lock`. A pasta `vendor/` fica no `.gitignore`. Quando outra pessoa baixa o projeto, `composer install` recria a pasta com as versões do `composer.lock`. [Composer — instalação e carregamento automático](https://getcomposer.org/doc/01-basic-usage.md#installing-dependencies)

| Comando | Quando usar |
| --- | --- |
| `composer install` | Ao receber um projeto que já tem suas dependências registradas. Este é o comando para rodar o exemplo da aula. |
| `composer require dompdf/dompdf` | Para acrescentar o Dompdf ao projeto. |
| `composer show` | Para listar os pacotes instalados. |
| `composer update dompdf/dompdf` | Para procurar uma versão compatível mais recente do Dompdf e atualizar o `composer.lock`. |
| `composer remove dompdf/dompdf` | Para retirar o Dompdf de um projeto que parou de usá-lo. |

Os comandos são executados na pasta que contém o `composer.json`. [Composer — comandos](https://getcomposer.org/doc/03-cli.md)

## 5. Exemplo — exportar os detalhes da turma

O sistema escolar da Aula 10 ganha o botão **Exportar PDF** na tela de detalhes. O botão envia o ID da turma em uma requisição GET. A tela e a exportação usam a mesma função para consultar o nome, o professor e os alunos matriculados. [Sistema da Aula 10](../10-upload-arquivos/) · [Código da tela de detalhes](exemplos/php/turma/detalhes.php)

O arquivo `exportar_pdf.php` importa a classe `Dompdf` e carrega o `autoload.php` criado pelo Composer.

```php
use Dompdf\Dompdf;

require __DIR__ . '/../../vendor/autoload.php';
```

O relatório é escrito em HTML. `ob_start()` guarda temporariamente a saída HTML. Depois, `ob_get_clean()` devolve esse conteúdo como uma string para o Dompdf. [PHP — buffer de saída](https://www.php.net/manual/pt_BR/function.ob-start.php)

```php
$pdf = new Dompdf();
$pdf->loadHtml($html, 'UTF-8');
$pdf->setPaper('A4');
$pdf->render();
$pdf->stream('turma-' . $id . '.pdf');
```

`loadHtml()` recebe o conteúdo, `render()` monta o PDF e `stream()` envia o documento ao navegador para download. [Dompdf — primeiros passos](https://github.com/dompdf/dompdf#quick-start) · [Código completo da exportação](exemplos/php/turma/exportar_pdf.php)

Para testar, instale as dependências e prepare o banco seguindo o guia. Abra **Turmas → Web 1 → Detalhes** e clique em **Exportar PDF**. Confira no arquivo o nome e o ID da turma, a professora e os alunos matriculados. [Guia do exemplo completo](exemplos/)
