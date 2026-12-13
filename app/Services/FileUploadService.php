<?php

namespace App\Services;

use App\Libraries\ApiException;
use App\Libraries\Bilingual;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Handles secure file uploads (random filename, real MIME check, size limits, protected storage).
 */
class FileUploadService
{
    public const MAX_PHOTO_BYTES  = 2097152; // 2 MB
    public const MAX_RESUME_BYTES = 5242880; // 5 MB

    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];

    private const ALLOWED_RESUME_MIMES = [
        'application/pdf'                                                         => 'pdf',
        'application/msword'                                                      => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];

    /**
     * Upload a JPG/PNG image into protected storage.
     */
    public function uploadImage(?UploadedFile $file, string $subDir, int $maxBytes = self::MAX_PHOTO_BYTES): string
    {
        $this->assertValidUpload($file);

        if ((int) $file->getSize() > $maxBytes) {
            throw new ApiException(Bilingual::msg('photo_size_exceeded'), 422);
        }

        $mime = strtolower((string) $file->getMimeType());
        $ext  = strtolower((string) $file->getClientExtension());

        if (! isset(self::ALLOWED_IMAGE_MIMES[$mime]) || ! in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            throw new ApiException(Bilingual::msg('photo_type_invalid'), 422);
        }

        $tempPath = $file->getTempName();
        if ($tempPath === '' || @getimagesize($tempPath) === false) {
            throw new ApiException(Bilingual::msg('photo_type_invalid'), 422);
        }

        $safeExt = self::ALLOWED_IMAGE_MIMES[$mime];

        return $this->moveToProtectedStorage($file, $subDir, $safeExt);
    }

    /**
     * Upload a PDF/DOC/DOCX resume into protected storage.
     */
    public function uploadResume(?UploadedFile $file, string $subDir, int $maxBytes = self::MAX_RESUME_BYTES): string
    {
        $this->assertValidUpload($file);

        if ((int) $file->getSize() > $maxBytes) {
            throw new ApiException(Bilingual::msg('resume_size_exceeded'), 422);
        }

        $mime = strtolower((string) $file->getMimeType());
        $ext  = strtolower((string) $file->getClientExtension());

        $safeExt = null;
        if (isset(self::ALLOWED_RESUME_MIMES[$mime]) && in_array($ext, ['pdf', 'doc', 'docx'], true)) {
            $safeExt = self::ALLOWED_RESUME_MIMES[$mime];
        } elseif ($mime === 'application/zip' && $ext === 'docx') {
            // DOCX archives can be reported as application/zip by libmagic
            $safeExt = 'docx';
        } elseif (in_array($mime, ['application/vnd.ms-office', 'application/cdfv2'], true) && $ext === 'doc') {
            $safeExt = 'doc';
        }

        if ($safeExt === null) {
            throw new ApiException(Bilingual::msg('resume_type_invalid'), 422);
        }

        return $this->moveToProtectedStorage($file, $subDir, $safeExt);
    }

    /**
     * Safely resolve a stored relative path within writable/uploads/.
     */
    public function resolveProtectedPath(?string $relativePath): ?string
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return null;
        }

        $baseDir = realpath(WRITEPATH . 'uploads');
        if ($baseDir === false) {
            return null;
        }

        $fullPath = realpath($baseDir . DIRECTORY_SEPARATOR . ltrim($relativePath, '\\/'));
        if ($fullPath === false || ! str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return is_file($fullPath) ? $fullPath : null;
    }

    /**
     * Delete a previously stored file safely inside writable/uploads/.
     */
    public function deleteProtectedFile(?string $relativePath): void
    {
        $fullPath = $this->resolveProtectedPath($relativePath);
        if ($fullPath !== null) {
            @unlink($fullPath);
        }
    }

    /**
     * Upload a public banner image into public/uploads/banners/ (validated MIME + getimagesize).
     */
    public function uploadPublicBannerImage(?UploadedFile $file, int $maxBytes = self::MAX_PHOTO_BYTES): string
    {
        $this->assertValidUpload($file);

        if ((int) $file->getSize() > $maxBytes) {
            throw new ApiException(Bilingual::msg('photo_size_exceeded'), 422);
        }

        $mime = strtolower((string) $file->getMimeType());
        $ext  = strtolower((string) $file->getClientExtension());

        if (! isset(self::ALLOWED_IMAGE_MIMES[$mime]) || ! in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            throw new ApiException(Bilingual::msg('photo_type_invalid'), 422);
        }

        $tempPath = $file->getTempName();
        if ($tempPath === '' || @getimagesize($tempPath) === false) {
            throw new ApiException(Bilingual::msg('photo_type_invalid'), 422);
        }

        $safeExt   = self::ALLOWED_IMAGE_MIMES[$mime];
        $targetDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'banners';
        if (! is_dir($targetDir) && ! mkdir($targetDir, 0755, true) && ! is_dir($targetDir)) {
            throw new ApiException('Unable to prepare banner storage.', 500);
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . $safeExt;
        $file->move($targetDir, $randomName);

        return 'uploads/banners/' . $randomName;
    }

    public function deletePublicFile(?string $relativePath): void
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return;
        }
        $baseDir  = realpath(FCPATH . 'uploads');
        $fullPath = $baseDir !== false ? realpath(FCPATH . ltrim($relativePath, '\\/')) : false;
        if ($baseDir !== false && $fullPath !== false && str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function assertValidUpload(?UploadedFile $file): void
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            throw new ApiException(Bilingual::msg('file_required'), 422);
        }

        if (! $file->isValid() || $file->hasMoved()) {
            throw new ApiException(Bilingual::msg('file_invalid'), 422);
        }
    }

    private function moveToProtectedStorage(UploadedFile $file, string $subDir, string $safeExt): string
    {
        $cleanSubDir = trim(str_replace(['..', '\\'], ['', '/'], $subDir), '/');
        $targetDir   = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanSubDir);

        if (! is_dir($targetDir) && ! mkdir($targetDir, 0750, true) && ! is_dir($targetDir)) {
            throw new ApiException('Unable to prepare upload storage.', 500);
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . $safeExt;
        $file->move($targetDir, $randomName);

        return $cleanSubDir . '/' . $randomName;
    }
}
