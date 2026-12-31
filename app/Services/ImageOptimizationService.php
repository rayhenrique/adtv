<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use InvalidArgumentException;

class ImageOptimizationService
{
    /**
     * @var array<string, int>
     */
    private const PROFILE_MAX_WIDTHS = [
        'hero' => 1600,
        'cover' => 1600,
        'banner' => 1600,
        'gallery' => 1200,
        'congregation' => 1200,
        'event' => 1200,
        'page' => 1600,
        'avatar' => 400,
    ];

    /**
     * @var list<string>
     */
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    private readonly ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver);
    }

    public function optimizeUpload(
        UploadedFile $file,
        string $directory,
        string $profile = 'cover',
        int $quality = 82,
    ): string {
        $mimeType = $file->getMimeType();

        if (! is_string($mimeType) || ! in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw new InvalidArgumentException('Tipo de arquivo de imagem não permitido.');
        }

        $binary = file_get_contents($file->getRealPath());

        if ($binary === false) {
            throw new InvalidArgumentException('Não foi possível ler o arquivo de imagem enviado.');
        }

        return $this->optimizeFromBinary($binary, $directory, $profile, $quality);
    }

    public function optimizeFromBinary(
        string $binary,
        string $directory,
        string $profile = 'cover',
        int $quality = 82,
    ): string {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->buffer($binary);

        if (! is_string($detectedMime) || ! in_array($detectedMime, self::ALLOWED_MIME_TYPES, true)) {
            throw new InvalidArgumentException('Conteúdo binário não corresponde a uma imagem válida.');
        }

        $maxWidth = self::PROFILE_MAX_WIDTHS[$profile] ?? 1200;

        $image = $this->manager->read($binary);
        $image->scaleDown(width: $maxWidth);

        $encoded = $image->toWebp(quality: $quality);

        $cleanDirectory = trim($directory, '/');
        $filename = Str::uuid()->toString().'.webp';
        $relativePath = $cleanDirectory !== '' ? "{$cleanDirectory}/{$filename}" : $filename;

        Storage::disk('public')->put($relativePath, (string) $encoded);

        return $relativePath;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
