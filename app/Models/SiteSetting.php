<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class SiteSetting extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['about_format' => 'array', 'about_gallery' => 'array'];

    protected $attributes = ['brand' => 'សិប្បកម្មបន្ទាយឆ្មា'];

    public static function current(): self
    {
        // A restored settings record can have a different auto-incremented ID.
        return static::orderBy('id')->first() ?? new static;
    }

    public function introVideos(): array
    {
        $intro = $this->video ? route('media', ['video', $this]) : self::embed($this->video_url);
        if (! $intro) {
            return [];
        }

        $videos = [$intro => ['វីដេអូណែនាំសិប្បកម្ម', (bool) $this->video, null]];
        $activities = ProductionStep::whereVisible(true)
            ->where(fn ($query) => $query->whereNotNull('video')->orWhereNotNull('video_url'))
            ->ordered()->get(['id', 'title', 'video', 'video_url', 'path']);
        foreach ($activities as $activity) {
            $src = $activity->video ? route('media', ['activity-video', $activity]) : self::embed($activity->video_url);
            if ($src) {
                $poster = $activity->path ? route('media', ['step', $activity]) : null;
                $videos[$src] ??= [$activity->title, (bool) $activity->video, $poster];
            }
        }

        return $videos;
    }

    public function aboutPhotos(iterable $products): array
    {
        $candidates = [];
        if ($this->about_photo) {
            $candidates[$this->about_photo] = [route('media', ['about_photo', $this]), $this->brand];
        }
        foreach ($this->about_gallery ?? [] as $key => $path) {
            $candidates[$path] = [route('media', ['about-'.$key, $this]), $this->brand];
        }
        foreach ($products as $product) {
            foreach ($product->images as $image) {
                if (str_contains($image->path, '-carton-')) {
                    $candidates[$image->path] = [route('media', ['image', $image]), $image->alt ?: $product->name];
                }
            }
        }

        // The About upload can be a separate copy of a product's carton photo.
        $disk = Storage::disk('local');
        $photos = [];
        foreach ($candidates as $path => [$url, $alt]) {
            if (! $disk->exists($path)) {
                continue;
            }
            $key = Cache::remember('about-photo:'.sha1($path), now()->addDay(),
                fn () => hash_file('xxh128', $disk->path($path)));
            $photos[$key] = [$photos[$key][0] ?? $url, $alt];
        }

        return array_values($photos);
    }

    public static function embed(?string $url): ?string
    {
        if (preg_match('~^https://(?:(?:www\.)?youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})(?:[?&][^#\s]*)?$~D', $url ?? '', $match)) {
            return 'https://www.youtube-nocookie.com/embed/'.$match[1];
        }
        if (preg_match('~^https://(?:www\.)?vimeo\.com/(\d+)$~D', $url ?? '', $match)) {
            return 'https://player.vimeo.com/video/'.$match[1];
        }

        return null;
    }

    public function chat(?string $product = null): string
    {
        return 'https://t.me/'.$this->telegram.($product ? '?text='.rawurlencode('សួស្តី ខ្ញុំចង់សាកសួរអំពី '.$product) : '');
    }
}
