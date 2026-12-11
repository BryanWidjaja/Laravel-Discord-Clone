<?php

namespace App\Services;

use App\Models\MessageAttachment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class FileCleanupService
{
    private const IMAGE_COLUMNS = ['avatar_path', 'banner_path', 'icon_path', 'image_path'];

    public function deleteMessageAttachments(Builder $messageQuery): void
    {
        $filePaths = MessageAttachment::query()
            ->whereIn('message_id', $messageQuery->select('id'))
            ->pluck('file_path')
            ->all();

        Storage::disk('public')->delete($filePaths);
    }

    public function deleteStoredImages(array $imagePaths): void
    {
        $storedPaths = array_filter($imagePaths, function (?string $imagePath) {
            return $this->isStoredUpload($imagePath);
        });

        Storage::disk('public')->delete(array_values($storedPaths));
    }

    public function replacedImagePaths(Model $model, array $changes): array
    {
        $replacedPaths = [];

        foreach (self::IMAGE_COLUMNS as $imageColumn) {
            if (array_key_exists($imageColumn, $changes)) {
                $replacedPaths[] = $model->getOriginal($imageColumn);
            }
        }

        return $replacedPaths;
    }

    private function isStoredUpload(?string $imagePath): bool
    {
        if ($imagePath === null || $imagePath === '') {
            return false;
        }

        $isHttpUrl = str_starts_with($imagePath, 'http://');
        $isHttpsUrl = str_starts_with($imagePath, 'https://');

        return ! $isHttpUrl && ! $isHttpsUrl && ! str_starts_with($imagePath, '/');
    }
}
