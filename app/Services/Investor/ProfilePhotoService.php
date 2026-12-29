<?php

namespace App\Services\Investor;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Menyimpan foto profil akun investor di disk media bersama
 * (STORE_MEDIA_DISK). Yang tersimpan di database hanya path relatif.
 */
class ProfilePhotoService
{
    public const DIRECTORY = 'investor-avatars';

    private const SIZE = 512;

    public function disk(): string
    {
        return (string) config('filesystems.store_media');
    }

    /**
     * Simpan foto sebagai persegi 512 px (WEBP bila GD mendukung), lalu
     * kembalikan path relatif. Bila gambar tidak dapat diproses, berkas asli
     * disimpan apa adanya.
     */
    public function store(User $user, UploadedFile $file): string
    {
        $directory = self::DIRECTORY.'/'.$user->getKey();
        $resized = $this->resize($file);

        if ($resized !== null) {
            $path = $directory.'/'.Str::uuid().'.'.$resized['extension'];
            $stored = Storage::disk($this->disk())->put($path, $resized['contents']);
        } else {
            $path = $file->store($directory, $this->disk());
            $stored = $path !== false;
        }

        abort_unless($stored && $path, 503, 'Penyimpanan foto sedang tidak tersedia.');

        return $path;
    }

    /**
     * Hapus berkas foto unggahan. Foto dari URL Google tidak pernah dihapus.
     */
    public function delete(?string $path): void
    {
        if (filled($path) && str_starts_with($path, self::DIRECTORY.'/')) {
            Storage::disk($this->disk())->delete($path);
        }
    }

    /**
     * @return array{contents: string, extension: string}|null
     */
    private function resize(UploadedFile $file): ?array
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        try {
            $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
            if ($source === false) {
                return null;
            }

            $width = imagesx($source);
            $height = imagesy($source);
            $side = min($width, $height);
            $target = min(self::SIZE, $side);
            $canvas = imagecreatetruecolor($target, $target);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
            imagecopyresampled($canvas, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $target, $target, $side, $side);

            $extension = function_exists('imagewebp') ? 'webp' : 'png';
            ob_start();
            $extension === 'webp' ? imagewebp($canvas, null, 85) : imagepng($canvas);
            $contents = (string) ob_get_clean();

            return $contents === '' ? null : ['contents' => $contents, 'extension' => $extension];
        } catch (Throwable) {
            return null;
        }
    }
}
