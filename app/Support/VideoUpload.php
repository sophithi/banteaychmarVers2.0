<?php

namespace App\Support;

use Illuminate\Http\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VideoUpload
{
    public const MAX_MB = 100;

    public const CHUNK_BYTES = 4 * 1024 * 1024;

    private const DIRECTORY = 'video-uploads';

    public static function append(Request $request): array
    {
        abort_unless($request->header('Content-Type') === 'application/octet-stream', 415);
        $data = $request->validate([
            'offset' => 'required|integer|min:0',
            'total' => 'required|integer|min:1|max:'.(self::MAX_MB * 1024 * 1024),
            'upload' => 'nullable|uuid',
        ]);
        $disk = Storage::disk('local');
        $offset = (int) $data['offset'];
        $total = (int) $data['total'];
        // Read at most one extra byte to detect oversized chunks.
        $chunk = stream_get_contents($request->getContent(true), self::CHUNK_BYTES + 1);
        if ($chunk === false || $chunk === '' || strlen($chunk) > self::CHUNK_BYTES) {
            self::failed();
        }
        $next = $offset + strlen($chunk);
        if ($next > $total) {
            self::failed();
        }

        if ($offset === 0) {
            // Reap interrupted uploads even on installations without a scheduler.
            $cutoff = now()->subDay()->timestamp;
            foreach ($disk->files(self::DIRECTORY) as $file) {
                if ($disk->lastModified($file) < $cutoff) {
                    $disk->delete($file);
                }
            }
            $id = (string) Str::uuid();
            if (! $disk->put(self::DIRECTORY.'/'.$id.'.part', $chunk)) {
                self::failed();
            }
            $request->session()->put(self::key($request, $id), $total);
        } else {
            $id = $data['upload'] ?? '';
            if ($request->session()->get(self::key($request, $id)) !== $total) {
                self::failed();
            }
            $path = $disk->path(self::DIRECTORY.'/'.$id.'.part');
            $stream = is_file($path) ? fopen($path, 'r+b') : false;
            if (! $stream) {
                self::failed();
            }
            try {
                if (! flock($stream, LOCK_EX) || fseek($stream, 0, SEEK_END) !== 0 || ftell($stream) !== $offset
                    || fwrite($stream, $chunk) !== strlen($chunk)) {
                    self::failed();
                }
            } finally {
                fclose($stream);
            }
        }

        return ['upload' => $id, 'offset' => $next];
    }

    public static function claim(Request $request): File
    {
        $id = $request->validate(['video_upload' => 'required|uuid|prohibits:video'])['video_upload'];
        $key = self::key($request, $id);
        $total = $request->session()->get($key);
        $disk = Storage::disk('local');
        $path = self::DIRECTORY.'/'.$id.'.part';
        if (! $total || ! $disk->exists($path) || $disk->size($path) !== $total) {
            self::failed();
        }

        // Claim the completed file once. Only the normal validated save can publish it.
        $claimed = self::DIRECTORY.'/'.Str::uuid().'.ready';
        if (! $disk->move($path, $claimed)) {
            self::failed();
        }
        $request->session()->forget($key);

        return new File($disk->path($claimed));
    }

    public static function discard(File $file): void
    {
        Storage::disk('local')->delete(self::DIRECTORY.'/'.$file->getFilename());
    }

    private static function key(Request $request, string $id): string
    {
        return 'video_uploads.'.$request->user()->getAuthIdentifier().'.'.$id;
    }

    private static function failed(): never
    {
        throw ValidationException::withMessages(['video' => 'ការបង្ហោះវីដេអូមិនបានសម្រេច។ សូមជ្រើសរើសឯកសារ ហើយព្យាយាមម្ដងទៀត។']);
    }
}
