<?php

namespace App\Services;

use App\Models\Aluno;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class StudentPhotoService
{
    public function thumbnailPath(string $original): string
    {
        return dirname($original).'/thumbnails/'.sha1('avatar-v1:'.$original).'.jpg';
    }

    public function response(Request $request, Aluno $student): Response
    {
        $disk = Storage::disk('local');
        abort_unless($student->foto_path && $disk->exists($student->foto_path), 404);
        $path = $this->thumbnailPath($student->foto_path);
        if (! $disk->exists($path)) {
            $this->generate($student->foto_path, $path);
        }
        // Preserve access to the original if a legacy image cannot be decoded.
        if (! $disk->exists($path)) {
            return $disk->response($student->foto_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        }
        $response = response()->file($disk->path($path), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPrivate();
        $response->setEtag(sha1($path));
        // Authentication and credential checks run before every conditional request.
        $response->isNotModified($request);

        return $response;
    }

    private function generate(string $original, string $target): void
    {
        $disk = Storage::disk('local');
        $source = @imagecreatefromstring($disk->get($original));
        if (! $source) {
            return;
        }
        $side = min(imagesx($source), imagesy($source));
        $size = min(256, $side);
        $image = imagecreatetruecolor($size, $size);
        try {
            imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
            imagecopyresampled($image, $source, 0, 0,
                (int) ((imagesx($source) - $side) / 2), (int) ((imagesy($source) - $side) / 2),
                $size, $size, $side, $side);
            imagedestroy($source);
            $orientation = function_exists('exif_read_data')
                ? ((@exif_read_data($disk->path($original)) ?: [])['Orientation'] ?? 1) : 1;
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($image, in_array($orientation, [2, 5, 7], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
            }
            $angle = match ($orientation) { 3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0 };
            if ($angle) {
                $rotated = imagerotate($image, $angle, 0);
                imagedestroy($image);
                $image = $rotated;
            }
            ob_start();
            imagejpeg($image, null, 82);
            $bytes = ob_get_clean();
            $temporary = $target.'.'.\Illuminate\Support\Str::uuid().'.tmp';
            try {
                if ($disk->put($temporary, $bytes, ['visibility' => 'private'])) {
                    $disk->move($temporary, $target);
                }
            } finally {
                $disk->delete($temporary);
            }
        } finally {
            imagedestroy($image);
        }
    }

    public function discardThumbnail(string $original): void
    {
        Storage::disk('local')->delete($this->thumbnailPath($original));
    }
}
