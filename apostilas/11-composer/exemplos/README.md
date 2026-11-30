# Exemplo completo — Sistema escolar com exportação em PDF

O projeto continua o sistema escolar da Aula 10. Ele reúne login, cadastros, matrículas, fotos de perfil e galerias. Na tela de detalhes da turma, o botão **Exportar PDF** baixa um relatório com os dados da turma e a lista de alunos matriculados. [Exemplo da Aula 10](../../10-upload-arquivos/exemplos/)

## 1. Instalar as dependências

Abra o CMD na raiz do repositório e execute os comandos abaixo. O Composer lê o `composer.lock` e instala o Dompdf e os pacotes que ele usa. [Como instalar o Composer no Windows](../README.md#3-instalar-o-composer-no-windows)

```bat
cd apostilas\11-composer\exemplos
composer install
```

## 2. Preparar o banco

Com o MySQL em execução, entre no console ainda na pasta `exemplos`.

```bat
mysql -u root -p --default-character-set=utf8mb4
```

No prompt `mysql>`, crie e popule o banco `escola_composer` uma vez.

```sql
SOURCE config/banco.sql;
SOURCE config/popular_banco.sql;
EXIT;
```

O exemplo usa um banco próprio, com os cadastros, as matrículas e as fotos de demonstração. Se o seu MySQL usa outro usuário, senha ou porta, ajuste a conexão. [config/conexao.php](config/conexao.php)

## 3. Exportar uma turma

Ainda no CMD, inicie o PHP na pasta `exemplos`.

```bat
php -S localhost:8000
```

1. Abra [http://localhost:8000/](http://localhost:8000/), crie uma conta e faça login.
2. Abra **Turmas → Web 1 → Detalhes** e clique em **Exportar PDF**.
3. Abra `turma-1.pdf` e confira o ID, o nome da turma, a professora Helena Costa e os alunos Ana Souza e Bruno Lima.
4. Matricule mais um aluno e exporte novamente para ver a lista atualizada.

| Arquivo | O que observar |
| --- | --- |
| [composer.json](composer.json) e [composer.lock](composer.lock) | A dependência pedida e as versões instaladas pelo Composer. |
| [detalhes.php](php/turma/detalhes.php) | O botão e o envio do ID da turma. |
| [exportar_pdf.php](php/turma/exportar_pdf.php) | A montagem do HTML e o envio do PDF. |
| [funcoes.php](php/funcoes.php) | A consulta usada tanto na tela quanto no relatório. |

As imagens de demonstração vêm do projeto da Aula 10. [Origem das imagens](../../10-upload-arquivos/exemplos/README.md#origem-das-imagens)

[Voltar à apostila](../README.md).
