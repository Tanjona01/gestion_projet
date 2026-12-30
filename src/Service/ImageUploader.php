<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ImageUploader
{
    private const MIME_EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(private readonly string $publicDirectory)
    {
    }

    public function store(?UploadedFile $file, string $category): ?string
    {
        if ($file === null) return null;
        if (!in_array($category, ['users', 'clients', 'projects'], true)) throw new \InvalidArgumentException('Unsupported image category.');
        if (!$file->isValid() || $file->getSize() > 5 * 1024 * 1024) throw new FileException('Image invalide ou supérieure à 5 Mo.');
        $extension = self::MIME_EXTENSIONS[$file->getMimeType() ?? ''] ?? null;
        if ($extension === null) throw new FileException('Utilisez une image JPG, PNG ou WebP.');
        $directory = $this->publicDirectory.DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.$category;
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) throw new FileException('Impossible de préparer le dossier d’images.');
        $filename = bin2hex(random_bytes(20)).'.'.$extension;
        $file->move($directory, $filename);
        return 'uploads/'.$category.'/'.$filename;
    }
}
