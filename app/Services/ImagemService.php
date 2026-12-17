<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Toda foto enviada é redesenhada em WebP com no máximo 1600px. Isso deixa o site leve e
 * descarta os metadados da foto do celular (inclusive a localização).
 */
class ImagemService
{
    private const LADO_MAXIMO = 1600;

    public function salvar(UploadedFile $arquivo, string $pasta): string
    {
        $caminho = $pasta.'/'.Str::random(32).'.webp';
        Storage::disk('public')->put($caminho, $this->converter($arquivo));

        return $caminho;
    }

    /** O caminho, ou null se o arquivo não existe ou é a foto lisa que o seeder grava. */
    public function semPlaceholder(?string $caminho): ?string
    {
        $conteudo = $caminho ? Storage::disk('public')->get($caminho) : null;

        if ($conteudo === null) {
            return null;
        }

        $placeholder = $this->converter(new UploadedFile(database_path('seeders/fotos/placeholder.png'), 'placeholder.png', 'image/png', null, true));

        return $conteudo === $placeholder ? null : $caminho;
    }

    private function converter(UploadedFile $arquivo): string
    {
        $imagem = @imagecreatefromstring((string) file_get_contents($arquivo->getRealPath()));

        if (! $imagem) {
            throw ValidationException::withMessages(['foto' => 'Não foi possível ler esta imagem.']);
        }

        $imagem = $this->endireitar($imagem, $arquivo);
        $maior = max(imagesx($imagem), imagesy($imagem));

        if ($maior > self::LADO_MAXIMO) {
            $imagem = imagescale($imagem, (int) round(imagesx($imagem) * self::LADO_MAXIMO / $maior));
        }

        imagepalettetotruecolor($imagem);
        imagesavealpha($imagem, true);

        ob_start();
        imagewebp($imagem, null, 82);

        return (string) ob_get_clean();
    }

    public function apagar(?string $caminho): void
    {
        if ($caminho) {
            Storage::disk('public')->delete($caminho);
        }
    }

    /** Fotos de celular vêm "deitadas", com a rotação certa guardada só nos metadados. */
    private function endireitar(GdImage $imagem, UploadedFile $arquivo): GdImage
    {
        if (! function_exists('exif_read_data') || $arquivo->getMimeType() !== 'image/jpeg') {
            return $imagem;
        }

        $angulo = match (@exif_read_data($arquivo->getRealPath())['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angulo ? imagerotate($imagem, $angulo, 0) : $imagem;
    }
}
