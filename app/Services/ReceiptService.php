<?php

namespace App\Services;

use App\Models\Expense;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ReceiptService
{
    protected const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB
    protected const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'application/pdf',
    ];

    public function upload(Expense $expense, UploadedFile $file): string
    {
        $this->validateFile($file);

        $extension = $file->getClientOriginalExtension();
        $filename = sprintf(
            '%s_%s.%s',
            time(),
            uniqid(),
            $extension
        );

        $path = sprintf(
            'receipts/%d/%d/%s',
            $expense->trip_id,
            $expense->id,
            $filename
        );

        // Upload to S3
        Storage::disk('s3')->put($path, file_get_contents($file), 'private');

        // Update expense with receipt URL
        $url = Storage::disk('s3')->url($path);
        $expense->update(['receipt_url' => $url]);

        return $url;
    }

    public function delete(Expense $expense): bool
    {
        if (!$expense->receipt_url) {
            return false;
        }

        // Extract path from S3 URL
        $path = $this->extractPathFromUrl($expense->receipt_url);

        if ($path && Storage::disk('s3')->exists($path)) {
            Storage::disk('s3')->delete($path);
        }

        $expense->update(['receipt_url' => null]);

        return true;
    }

    public function getSignedUrl(Expense $expense): ?string
    {
        if (!$expense->receipt_url) {
            return null;
        }

        $path = $this->extractPathFromUrl($expense->receipt_url);

        if ($path) {
            return Storage::disk('s3')->temporaryUrl(
                $path,
                now()->addMinutes(60)
            );
        }

        return $expense->receipt_url;
    }

    protected function validateFile(UploadedFile $file): void
    {
        if ($file->getSize() > self::MAX_FILE_SIZE) {
            throw new \InvalidArgumentException('File size exceeds 5MB limit.');
        }

        if (!in_array($file->getMimeType(), self::ALLOWED_MIMES)) {
            throw new \InvalidArgumentException('File type not allowed. Allowed: JPEG, PNG, PDF.');
        }
    }

    protected function extractPathFromUrl(string $url): ?string
    {
        // Handle S3 URL format
        if (preg_match('/receipts\/.+$/', $url, $matches)) {
            return $matches[0];
        }

        return null;
    }
}
