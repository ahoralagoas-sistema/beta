<?php

namespace App\Modules\Media;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ImageVariants
{
    public const WIDTHS = ['s' => 240, 'm' => 640, 'l' => 1600];

    public function decode(string $bytes): GdImage
    {
        $info = @getimagesizefromstring($bytes);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] < 1 || $info[1] < 1 || $info[0] > 8000 || $info[1] > 8000 || $info[0] * $info[1] > 16000000) {
            throw ValidationException::withMessages(['files' => 'Use imagens JPEG, PNG ou WebP válidas, com até 16 milhões de pixels.']);
        }

        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            throw ValidationException::withMessages(['files' => 'Um dos arquivos não pôde ser lido como imagem.']);
        }
        imagepalettetotruecolor($image);
        imagesavealpha($image, true);

        return $image;
    }

    public function generate(GdImage $source, string $directory, array &$createdPaths): array
    {
        abort_unless(function_exists('imagewebp') && (imagetypes() & IMG_WEBP), 503, 'Esta instalação precisa de GD com suporte a WebP.');
        $supportsAvif = function_exists('imageavif') && (imagetypes() & IMG_AVIF);
        $variants = [];

        foreach (self::WIDTHS as $key => $limit) {
            $width = min($limit, imagesx($source));
            $height = max(1, (int) round(imagesy($source) * $width / imagesx($source)));
            $scaled = imagecreatetruecolor($width, $height);
            imagealphablending($scaled, false);
            imagesavealpha($scaled, true);
            imagecopyresampled($scaled, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
            $variants[$key]['webp'] = $this->encode($scaled, "{$directory}/{$key}.webp", 'imagewebp', 84, $createdPaths);
            if ($supportsAvif) {
                $variants[$key]['avif'] = $this->encode($scaled, "{$directory}/{$key}.avif", 'imageavif', 68, $createdPaths);
            }
        }

        return $variants;
    }

    public function put(string $path, string $bytes, array &$createdPaths): string
    {
        $createdPaths[] = $path;
        if (! Storage::disk('local')->put($path, $bytes)) {
            throw new RuntimeException('Não foi possível gravar os arquivos da biblioteca de mídia.');
        }

        return $path;
    }

    private function encode(GdImage $image, string $path, callable $encoder, int $quality, array &$createdPaths): string
    {
        ob_start();
        try {
            $ok = $encoder($image, null, $quality);
            $encoded = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $ok || ! is_string($encoded) || $encoded === '') {
            throw new RuntimeException('Falha ao processar uma variante de imagem.');
        }

        return $this->put($path, $encoded, $createdPaths);
    }
}
