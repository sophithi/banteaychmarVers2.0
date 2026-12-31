<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\Faq;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductionStep;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ShowcaseController extends Controller
{
    private function products()
    {
        return Product::published()->ordered()->with(['category', 'images']);
    }

    private function packProducts()
    {
        return Product::published()->whereHas('packs')->with('packs')->ordered()->get();
    }

    private function covers()
    {
        return $this->products()->whereHas('images')->reorder('featured', 'desc')->ordered()->limit(2)->get();
    }

    private function servingProducts()
    {
        return Product::published()->whereIn('slug', array_keys(config('servings')))
            ->ordered()->get(['slug', 'name']);
    }

    private function activityHighlights(bool $photosOnly = false)
    {
        return ProductionStep::whereVisible(true)
            ->when($photosOnly,
                fn ($query) => $query->whereNotNull('path')->whereNull('video')->whereNull('video_url'),
                fn ($query) => $query->where(fn ($media) => $media->whereNotNull('path')->orWhereNotNull('video')->orWhereNotNull('video_url'))
            )
            ->ordered()->limit(3)->get();
    }

    public function home()
    {
        $products = $this->products()->where('featured', true)->with('packs')->limit(6)->get();
        $servingProducts = $this->servingProducts();
        $site = SiteSetting::current();
        $videos = $site->introVideos();
        // The introduction playlist already includes every public activity video.
        $activities = $this->activityHighlights(photosOnly: ! empty($videos));
        $covers = $this->covers();
        $displayProducts = $covers;
        $packProducts = $this->packProducts();
        $faqs = Faq::whereVisible(true)->ordered()->limit(4)->get();
        $certificates = Certificate::published()->limit(3)->get();
        $draftPreview = false;
        if ($covers->isEmpty() && request()->user()?->can('admin')) {
            $covers = Product::where('status', 'draft')->where('featured', true)
                ->whereHas('images')->with('images')->ordered()->limit(2)->get();
            $draftPreview = $covers->isNotEmpty();
        }
        $photos = $covers
            ->map(function ($product) {
                $image = $product->images->first();
                return [
                    route('media', ['image', $image]),
                    $image->alt ?: $product->name,
                    $image->pouchStyle(),
                    $product->status === 'published' ? route('product', $product->slug) : route('admin.preview', $product),
                ];
            });
        if (! Product::exists()) {
            $photos = [
                [route('media', ['brand', 1]), 'ម៉ាយូនេសបន្ទាយឆ្មា', 'mayo-pack', null],
                [route('media', ['brand', 2]), 'ទឹកលាបភីហ្សាបន្ទាយឆ្មា', 'pizza', null],
            ];
        }

        return response()->view('site.pages.home', compact(
            'site', 'products', 'photos', 'draftPreview', 'displayProducts', 'servingProducts', 'packProducts',
            'videos', 'activities', 'faqs', 'certificates'
        ))
            ->header('Cache-Control', 'private, no-store');
    }

    public function catalog(Request $request)
    {
        abort_unless(is_string($request->query('q') ?? '') && is_string($request->query('category') ?? ''), 400);
        $search = mb_substr(trim($request->query('q') ?? ''), 0, 200);
        $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $category = $request->query('category') ?? '';
        $categories = Category::whereHas('products', fn ($q) => $q->published())->ordered()->get();
        $products = $this->products()
            ->when($search !== '', fn ($q) => $q->where(function ($query) use ($pattern) {
                $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("summary LIKE ? ESCAPE '!'", [$pattern]);
            }))
            ->when($category !== '', fn ($q) => $q->whereHas('category', fn ($q) => $q->whereSlug($category)))
            ->paginate(9)->withQueryString();

        if ($products->currentPage() > $products->lastPage()) {
            return redirect($products->url($products->lastPage()));
        }

        return view('site.pages.products.index', compact('products', 'search', 'category', 'categories'));
    }

    public function product(string $slug)
    {
        return $this->detail($this->products()->whereSlug($slug)->firstOrFail());
    }

    public function preview(Product $product)
    {
        return response($this->detail($product, true))->header('Cache-Control', 'private, no-store');
    }

    public function previewActivity(ProductionStep $activity)
    {
        return response()->view('site.pages.production', [
            'items' => collect([$activity]),
            'previewActivity' => $activity,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function detail(Product $product, bool $preview = false)
    {
        $products = $this->products()->whereKeyNot($product->id)
            ->reorder()->orderByRaw('category_id = ? desc', [$product->category_id])->ordered()->limit(3)->get();

        return view('site.pages.products.show', compact('product', 'products', 'preview'));
    }

    public function page(Request $request)
    {
        $page = $request->route()->getName();
        $items = match ($page) {
            'production' => ProductionStep::query(),
            'faq' => Faq::query(),
            default => null
        };

        $data = ['page' => $page, 'items' => $items?->whereVisible(true)->ordered()->get()];
        if ($page === 'wholesale') {
            $data['packProducts'] = $this->packProducts();
        }
        if ($page === 'certificates') {
            $data['certificates'] = Certificate::published()->get();
        }
        if (in_array($page, ['about', 'wholesale'])) {
            $data['displayProducts'] = $this->covers();
        }
        if ($page === 'about') {
            $data['servingProducts'] = $this->servingProducts();
            $data['activities'] = $this->activityHighlights();
        }

        return view('site.pages.'.$page, $data);
    }

    public function media(string $kind, int $id)
    {
        if ($kind === 'brand') {
            abort_unless(in_array($id, [1, 2]) && ! Product::exists(), 404);

            return response()->file(resource_path($id === 1 ? 'images/mayo_no.png' : 'photos/pizza.png'), ['Cache-Control' => 'no-store']);
        }
        $admin = request()->user()?->can('admin');
        $path = match ($kind) {
            'image' => ProductImage::when(! $admin, fn ($q) => $q->whereHas('product', fn ($q) => $q->published()))->findOrFail($id)->path,
            'certificate' => Certificate::when(! $admin, fn ($q) => $q->whereVisible(true))->findOrFail($id)->path,
            'step', 'activity-video' => ProductionStep::when(! $admin, fn ($q) => $q->whereVisible(true))
                ->findOrFail($id)->getAttribute($kind === 'step' ? 'path' : 'video'),
            'video','logo','about_photo' => SiteSetting::findOrFail($id)->$kind,
            default => preg_match('/^about-([a-z0-9]+)$/i', $kind, $matches)
                ? (SiteSetting::findOrFail($id)->about_gallery[$matches[1]] ?? null) : null,
        };
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
        ])->setPrivate();
    }
}
