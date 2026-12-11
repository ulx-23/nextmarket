<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

class UploadService
{
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
    ];

    private const ALLOWED_DOC_MIMES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    /**
     * Securely validates MIME & size and moves uploaded image into public/assets/uploads/{folder}
     *
     * @return array{ok: bool, path?: string, error?: string}
     */
    public static function uploadImage(?UploadedFile $file, string $folder, int $maxSizeKB = 3072): array
    {
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return ['ok' => false, 'error' => 'File tidak valid atau gagal diunggah.'];
        }

        if ($file->getSizeByUnit('kb') > $maxSizeKB) {
            return ['ok' => false, 'error' => 'Ukuran file melebihi batas maksimum (' . round($maxSizeKB / 1024, 1) . ' MB).'];
        }

        $mime = strtolower((string) $file->getMimeType());
        if (! in_array($mime, self::ALLOWED_IMAGE_MIMES, true)) {
            return ['ok' => false, 'error' => 'Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.'];
        }

        $safeFolder = preg_replace('/[^a-z0-9_\-]/i', '', $folder);
        $targetDir  = FCPATH . 'assets/uploads/' . $safeFolder;
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        return [
            'ok'   => true,
            'path' => 'assets/uploads/' . $safeFolder . '/' . $newName,
        ];
    }

    /**
     * Securely validates KYC / Store Document (Image or PDF)
     *
     * @return array{ok: bool, path?: string, error?: string}
     */
    public static function uploadDocument(?UploadedFile $file, int $maxSizeKB = 5120): array
    {
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return ['ok' => false, 'error' => 'Dokumen tidak valid.'];
        }

        if ($file->getSizeByUnit('kb') > $maxSizeKB) {
            return ['ok' => false, 'error' => 'Ukuran dokumen melebihi batas 5 MB.'];
        }

        $mime = strtolower((string) $file->getMimeType());
        if (! in_array($mime, self::ALLOWED_DOC_MIMES, true)) {
            return ['ok' => false, 'error' => 'Format dokumen harus PDF, JPG, PNG, atau WEBP.'];
        }

        $targetDir = FCPATH . 'assets/uploads/documents';
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        return [
            'ok'   => true,
            'path' => 'assets/uploads/documents/' . $newName,
        ];
    }
}
