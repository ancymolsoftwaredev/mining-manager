<?php

namespace App\Services;

use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns an uploaded file into a clean JPEG we generated ourselves.
 *
 * Why a "PHP file renamed to .jpg" can never run here:
 *  1. Nothing from the client is trusted: not the file name, not the
 *     extension, not the Content-Type header.
 *  2. The bytes must decode as a real JPEG/PNG/WebP with GD. A text file
 *     with <?php ... ?> fails here and is rejected.
 *  3. A real image with PHP hidden inside (EXIF comment, appended data,
 *     "polyglot" files) is decoded to raw pixels and re-encoded. Only pixel
 *     data survives, so the payload is gone.
 *  4. The result is saved under a random UUID name with an extension we
 *     choose (.jpg), on the private disk (storage/app/private), which is
 *     outside the web root. The web server never serves it directly and
 *     PHP-FPM is only allowed to run public/index.php anyway (see README).
 *  5. It's streamed back through a controller with a fixed image/jpeg
 *     Content-Type and "X-Content-Type-Options: nosniff".
 */
class AvatarService
{
    private const ALLOWED_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public const DISK = 'local';

    public function replace(User $user, UploadedFile $file): string
    {
        $jpeg = $this->reencode((string) file_get_contents($file->getRealPath()));

        $path = 'avatars/'.Str::uuid().'.jpg';
        Storage::disk(self::DISK)->put($path, $jpeg);

        $previous = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path])->save();

        if ($previous) {
            Storage::disk(self::DISK)->delete($previous);
        }

        return $path;
    }

    private function reencode(string $bytes): string
    {
        $info = @getimagesizefromstring($bytes);

        if ($info === false || ! in_array($info[2], self::ALLOWED_TYPES, true)) {
            $this->reject();
        }

        [$width, $height] = $info;
        $maxSide = config('mining.avatar.max_source_dimension');

        // Guard against decompression bombs before GD allocates memory.
        if ($width < 1 || $height < 1 || $width > $maxSide || $height > $maxSide) {
            $this->reject('The image dimensions are not allowed.');
        }

        $source = @imagecreatefromstring($bytes);

        if (! $source instanceof GdImage) {
            $this->reject();
        }

        $box = config('mining.avatar.output_size');
        $scale = min($box / $width, $box / $height, 1);
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        // White background so transparent PNGs don't turn black.
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 85);

        return (string) ob_get_clean();
    }

    private function reject(string $message = 'The file must be a valid JPG, PNG or WebP image.'): never
    {
        throw ValidationException::withMessages(['avatar' => $message]);
    }
}
