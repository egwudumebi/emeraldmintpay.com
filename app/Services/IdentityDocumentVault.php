<?php

namespace App\Services;

use App\Models\IdentityCheck;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores identity document and selfie uploads encrypted on the private disk.
 */
class IdentityDocumentVault
{
    private const DISK = 'local';

    public function store(User $user, UploadedFile $file, string $kind = 'document'): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $folder = $kind === 'selfie' ? 'identity-selfies' : 'identity-documents';
        $path = $folder.'/'.$user->id.'/'.Str::uuid().'.'.$extension.'.enc';

        Storage::disk(self::DISK)->put($path, Crypt::encryptString((string) $file->get()));

        return $path;
    }

    /**
     * @return array{contents: string, mime: string, filename: string}|null
     */
    public function open(IdentityCheck $check, string $kind = 'document'): ?array
    {
        $path = $kind === 'selfie' ? $check->selfie_path : $check->document_path;

        if (blank($path) || ! Storage::disk(self::DISK)->exists($path)) {
            return null;
        }

        $extension = pathinfo(Str::beforeLast($path, '.enc'), PATHINFO_EXTENSION);

        return [
            'contents' => Crypt::decryptString((string) Storage::disk(self::DISK)->get($path)),
            'mime' => match ($extension) {
                'pdf' => 'application/pdf',
                'png' => 'image/png',
                'webp' => 'image/webp',
                default => 'image/jpeg',
            },
            'filename' => 'identity-'.$kind.'-'.$check->user_id.'.'.$extension,
        ];
    }
}
