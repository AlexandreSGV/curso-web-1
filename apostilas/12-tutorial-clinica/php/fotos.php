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
