<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\Faq;
use App\Models\Product;
use App\Models\ProductionStep;
use App\Models\SiteSetting;
use App\Support\VideoUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    const SECTIONS = [
        'products' => Product::class, 'categories' => Category::class,
        'production' => ProductionStep::class, 'certificates' => Certificate::class,
        'faq' => Faq::class, 'about' => SiteSetting::class, 'wholesale' => SiteSetting::class,
        'video' => SiteSetting::class, 'settings' => SiteSetting::class,
    ];

    const IMAGE = 'image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=6000,max_height=6000';

    const ORDER = 'nullable|integer|min:0|max:999999';

    public function dashboard()
    {
        $products = Product::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.pages.dashboard', [
            'counts' => [
                'published' => $products['published'] ?? 0,
                'draft' => $products['draft'] ?? 0,
                'production' => ProductionStep::count(),
                'certificates' => Certificate::count(),
            ],
            'recentProducts' => Product::with('images')->latest('updated_at')->latest('id')->limit(5)->get(),
            'recentActivities' => ProductionStep::latest('updated_at')->latest('id')->limit(4)->get(),
        ]);
    }

    private function model($section)
    {
        return self::SECTIONS[$section] ?? abort(404);
    }

    public function index(string $section)
    {
        $class = $this->model($section);
        if ($class === SiteSetting::class) {
            return to_route('admin.edit', $section);
        }

        $statuses = match ($section) {
            'products' => __('admin.statuses'),
            'categories' => [],
            default => ['visible' => 'បានផ្សព្វផ្សាយ', 'hidden' => 'បានលាក់'],
        };
        $types = $section === 'production' ? ['video' => 'វីដេអូ', 'photo' => 'រូបភាព', 'text' => 'អត្ថបទ'] : [];
        $search = request()->query('q') ?? '';
        $status = request()->query('status') ?? '';
        $type = request()->query('type') ?? '';
        abort_unless(is_string($search) && is_string($status) && is_string($type), 400);
        $search = mb_substr(trim($search), 0, 200);
        $status = isset($statuses[$status]) ? $status : '';
        $type = isset($types[$type]) ? $type : '';

        $query = $class::ordered();
        if ($section === 'products') {
            $query->with('images');
        }
        if ($search !== '') {
            $column = match ($section) {
                'products', 'categories' => 'name',
                'faq' => 'question',
                default => 'title',
            };
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw("$column LIKE ? ESCAPE '!'", [$pattern]);
        }
        if ($status !== '') {
            if ($section === 'products') {
                $query->whereStatus($status);
            } else {
                $query->whereVisible($status === 'visible');
            }
        }
        if ($type === 'video') {
            $query->where(fn ($q) => $q->whereNotNull('video')->orWhereNotNull('video_url'));
        } elseif ($type !== '') {
            $query->whereNull('video')->whereNull('video_url');
            if ($type === 'photo') {
                $query->whereNotNull('path');
            } else {
                $query->whereNull('path');
            }
        }

        $items = $query->paginate(20)->appends(request()->only(['q', 'status', 'type']));
        if ($items->currentPage() > $items->lastPage()) {
            return redirect($items->url($items->lastPage()));
        }

        return view('admin.pages.records.index', compact('section', 'items', 'search', 'statuses', 'status', 'types', 'type'));
    }

    private function record($section, $id)
    {
        $class = $this->model($section);
        if ($class === SiteSetting::class) {
            abort_if($id !== null, 404);

            return SiteSetting::current();
        }

        return $id !== null ? $class::findOrFail($id) : new $class;
    }

    public function edit(string $section, ?int $id = null)
    {
        $item = $this->record($section, $id);
        $fields = array_keys($this->rules($section, $item));

        return view('admin.pages.records.edit', compact('section', 'item', 'fields') + [
            'categories' => Category::ordered()->get(),
            'storedFiles' => $this->storedFiles($section, $item, $fields),
        ]);
    }

    private function storedFiles(string $section, $item, array $fields): array
    {
        $files = [];
        $disk = Storage::disk('local');
        foreach (array_intersect($fields, ['path', 'about_photo', 'logo', 'video']) as $field) {
            $path = $item->$field;
            if (! $path) {
                continue;
            }

            $kind = match ($field) {
                'path' => $section === 'production' ? 'step' : 'certificate',
                'video' => $section === 'production' ? 'activity-video' : 'video',
                default => $field,
            };
            $bytes = $disk->exists($path) ? $disk->size($path) : null;
            $files[$field] = [
                'url' => $bytes === null ? null : route('media', [$kind, $item]),
                'format' => strtoupper(pathinfo($path, PATHINFO_EXTENSION)),
                'size' => match (true) {
                    $bytes === null => null,
                    $bytes < 1024 => $bytes.' B',
                    $bytes < 1048576 => number_format($bytes / 1024, 1).' KB',
                    default => number_format($bytes / 1048576, 1).' MB',
                },
            ];
        }

        return $files;
    }

    private function rules($section, $item)
    {
        $title = 'required|string|max:255';
        $line = 'nullable|string|max:255';
        $text = 'nullable|string|max:12000';
        $image = 'nullable|'.self::IMAGE;
        $order = ['sort_order' => self::ORDER];
        $visible = ['visible' => 'boolean'] + $order;
        $slug = ['name' => $title, 'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique($item->getTable(), 'slug')->ignore($item)]];

        return match ($section) {
            'categories' => $slug + $order,
            'products' => $slug + [
                'category_id' => 'required|integer|exists:categories,id',
                'summary' => 'nullable|string|max:500', 'description' => $text, 'usage_notes' => $text,
                'storage' => $text, 'ingredients' => $text,
                'status' => 'required|in:draft,published,archived', 'featured' => 'boolean',
            ] + $order,
            'production' => ['title' => $title, 'description' => $text, 'path' => $image] + $this->videoRules() + $visible,
            'certificates' => [
                'title' => $title, 'issuer' => $line, 'issued' => 'nullable|date_format:Y-m-d',
                'expires' => 'nullable|date_format:Y-m-d'.(request()->filled('issued') ? '|after_or_equal:issued' : ''),
                'path' => ['bail', $item->path ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192',
                    function ($key, $file, $fail) {
                        $valid = $file->getMimeType() === 'application/pdf'
                            ? file_get_contents($file->getRealPath(), false, null, 0, 5) === '%PDF-'
                            : @getimagesize($file->getRealPath()) !== false;
                        if (! $valid) {
                            $fail('សូមជ្រើសរើសរូបភាព ឬឯកសារ PDF នៃវិញ្ញាបនបត្រដែលត្រឹមត្រូវ។');
                        }
                    }],
            ] + $visible,
            'faq' => ['question' => $title, 'answer' => 'required|string|max:12000', 'page' => 'nullable|in:products,about,production,certificates,contact,wholesale'] + $visible,
            'about' => ['about_title' => 'nullable|string|max:255', 'about' => $text, 'about_photo' => $image],
            'wholesale' => ['wholesale' => $text],
            'video' => $this->videoRules(),
            'settings' => [
                'brand' => $title, 'logo' => $image,
                'phone' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9 ()-]{5,23}$/D'],
                'telegram' => ['nullable', 'string', 'regex:/^[a-zA-Z][a-zA-Z0-9_]{4,31}$/D'],
                'facebook_url' => ['nullable', 'url:https', 'max:1500', 'regex:~^https://(?:(?:www|m)\.)?facebook\.com/[^/?#\s]~i'],
                'youtube_url' => ['nullable', 'url:https', 'max:1500', 'regex:~^https://(?:(?:www|m)\.)?youtube\.com/(?:@|channel/|c/|user/)[^/?#\s]+~i'],
                'address' => 'nullable|string|max:1000', 'hours' => $line,
                'map_url' => ['nullable', 'url:https', 'max:1500', 'regex:~^https://(?:(?:www\.)?google\.com/maps/|maps\.google\.com/|maps\.app\.goo\.gl/|goo\.gl/maps/|(?:www\.)?openstreetmap\.org/)~'],
            ],
        };
    }

    private function videoRules(): array
    {
        return [
            'video_url' => ['bail', 'nullable', 'string', 'url:https', 'max:255', 'prohibits:video', function ($key, $value, $fail) {
                if (! SiteSetting::embed($value)) {
                    $fail('សូមប្រើតំណវីដេអូពី YouTube, youtu.be ឬ Vimeo។');
                }
            }],
            'video' => 'nullable|file|mimetypes:video/mp4,video/webm|max:'.(VideoUpload::MAX_MB * 1024),
        ];
    }

    private function childrenRules()
    {
        $image = 'exclude_if:images.*.remove,1|';
        $pack = 'exclude_if:packs.*.remove,1|';

        return [
            'images' => 'array', 'images.*' => 'array:id,alt,sort_order,file,remove',
            'images.*.id' => 'nullable|integer|min:1', 'images.*.alt' => $image.'nullable|string|max:255',
            'images.*.sort_order' => $image.self::ORDER, 'images.*.file' => $image.'nullable|'.self::IMAGE,
            'images.*.remove' => 'boolean',
            'packs' => 'array', 'packs.*' => 'array:id,label,amount,unit,units_per_case,sort_order,remove',
            'packs.*.id' => 'nullable|integer|min:1', 'packs.*.label' => $pack.'nullable|string|max:255',
            'packs.*.amount' => $pack.'nullable|numeric|decimal:0,3|gt:0|max:999999999',
            'packs.*.unit' => $pack.'nullable|string|max:30',
            'packs.*.units_per_case' => $pack.'nullable|integer|min:1|max:999999',
            'packs.*.sort_order' => $pack.self::ORDER, 'packs.*.remove' => 'boolean',
        ];
    }

    public function uploadVideoChunk(Request $request)
    {
        $chunk = VideoUpload::append($request);

        return response()->noContent(204, [
            'Upload-Id' => $chunk['upload'],
            'Upload-Offset' => (string) $chunk['offset'],
        ]);
    }

    public function redirectToEditor(string $section, ?int $id = null)
    {
        $this->model($section);

        return to_route('admin.edit', [$section, $id]);
    }

    public function save(Request $request, string $section, ?int $id = null)
    {
        $item = $this->record($section, $id);
        $rules = $this->rules($section, $item);
        $added = $obsolete = [];
        $pending = null;
        try {
            $input = $request->all();
            if (isset($rules['video']) && $request->filled('video_upload')) {
                $pending = VideoUpload::claim($request);
                $input['video'] = $pending;
            }
            $extra = match ($section) {
                'products' => $this->childrenRules(),
                'about' => [
                    'format' => 'nullable|string|json|max:250000',
                    'photos' => 'array|max:12', 'photos.*' => self::IMAGE,
                    'discard' => 'array', 'discard.*' => 'string|alpha_num',
                ],
                default => [],
            };
            $data = Validator::make($input, $rules + $extra)->validate();
            DB::transaction(function () use ($section, $item, $request, $data, $rules, &$added, &$obsolete) {
                $fields = Arr::only($data, array_keys($rules));
                if ($item->exists) {
                    $item->newQuery()->lockForUpdate()->findOrFail($item->id);
                    $item->refresh();
                }
                if (isset($rules['slug']) && blank($fields['slug'] ?? null)) {
                    $slug = Str::slug($fields['name']);
                    $base = rtrim(Str::limit($slug ?: 'item', 135, ''), '-');
                    $fields['slug'] = $item->slug ?? $base.'-'.Str::lower(Str::random(8));
                }
                if (isset($rules['sort_order'])) {
                    $fields['sort_order'] ??= 0;
                }
                foreach (['visible', 'featured'] as $flag) {
                    if (isset($rules[$flag])) {
                        $fields[$flag] = $request->boolean($flag);
                    }
                }
                foreach (array_intersect(['path', 'logo', 'about_photo', 'video'], array_keys($rules)) as $key) {
                    $upload = $data[$key] ?? null;
                    unset($fields[$key]);
                    $remove = ($section !== 'certificates' && $request->boolean('remove_'.$key))
                        || ($key === 'video' && ! empty($fields['video_url']));
                    if ($upload || $remove) {
                        if ($key === 'video' && $upload) {
                            $fields['video_url'] = null;
                        }
                        if ($item->$key) {
                            $obsolete[] = $item->$key;
                        }
                        $fields[$key] = $upload ? $this->store($upload, $added) : null;
                    }
                }
                if ($section === 'about') {
                    if (array_key_exists('about', $data)) {
                        $fields['about_format'] = \App\Support\AboutText::parse($data['format'] ?? null, $data['about'] ?? '');
                    }
                    $gallery = $item->about_gallery ?? [];
                    foreach ($data['discard'] ?? [] as $key) {
                        if (isset($gallery[$key])) {
                            $obsolete[] = $gallery[$key];
                            unset($gallery[$key]);
                        }
                    }
                    foreach ($data['photos'] ?? [] as $photo) {
                        $gallery[Str::random(20)] = $this->store($photo, $added);
                    }
                    if (count($gallery) > 12) {
                        throw ValidationException::withMessages(['photos' => 'អាចបញ្ចូលរូបភាពបន្ថែមបានត្រឹម 12 រូប។']);
                    }
                    $fields['about_gallery'] = $gallery;
                }
                $item->fill($fields)->save();
                if ($section === 'products') {
                    $this->syncChildren($item, $data, $added, $obsolete);
                }
            });
        } catch (\Throwable $error) {
            if ($added) {
                Storage::disk('local')->delete($added);
            }
            if ($error instanceof ValidationException) {
                $error->redirectTo(route('admin.edit', [$section, $id]));
            }
            throw $error;
        } finally {
            if ($pending) {
                VideoUpload::discard($pending);
            }
        }
        Storage::disk('local')->delete($obsolete);

        return to_route('admin.edit', [$section, $item instanceof SiteSetting ? null : $item->id], 303)
            ->with('success', 'បានរក្សាទុកការកែប្រែ។');
    }

    private function store($file, &$added, string $prefix = '')
    {
        $path = Storage::disk('local')->putFileAs('showcase', $file, $prefix.$file->hashName());
        if (! $path) {
            throw ValidationException::withMessages(['file' => 'មិនអាចរក្សាទុកឯកសារបានទេ។']);
        }

        return $added[] = $path;
    }

    private function syncChildren(Product $item, array $data, &$added, &$obsolete)
    {
        foreach (['images' => 30, 'packs' => 50] as $group => $limit) {
            $created = false;
            foreach ($data[$group] ?? [] as $i => $row) {
                $child = ! empty($row['id']) ? $item->$group()->findOrFail($row['id']) : $item->$group()->make();
                if (! empty($row['remove'])) {
                    if ($child->path) {
                        $obsolete[] = $child->path;
                    }
                    $child->delete();

                    continue;
                }
                $row['sort_order'] ??= 0;
                if ($group === 'images') {
                    if (! empty($row['file'])) {
                        if ($child->path) {
                            $obsolete[] = $child->path;
                        }
                        // About and Wholesale identify carton photos by their storage prefix.
                        $carton = $child->exists ? $child->cartonStyle() : null;
                        $child->path = $this->store($row['file'], $added, $carton ? $carton.'-carton-' : '');
                    }
                    if (! $child->path) {
                        if (empty($row['alt'])) {
                            continue;
                        }
                        throw ValidationException::withMessages(["images.$i.file" => 'សូមជ្រើសរើសរូបថតសម្រាប់អត្ថបទពិពណ៌នានេះ។']);
                    }
                } else {
                    if (! filled($row['label'] ?? null)) {
                        if (! $child->exists && ! array_filter(Arr::only($row, ['unit', 'amount', 'units_per_case']), 'filled')) {
                            continue;
                        }
                        throw ValidationException::withMessages(["packs.$i.label" => 'សូមបញ្ចូលឈ្មោះកញ្ចប់។']);
                    }
                    if (filled($row['unit'] ?? null) !== filled($row['amount'] ?? null)) {
                        throw ValidationException::withMessages(["packs.$i.amount" => 'សូមបញ្ចូលបរិមាណសុទ្ធ និងឯកតា ឬទុកទាំងពីរឱ្យទទេ។']);
                    }
                }
                $child->fill(Arr::except($row, ['id', 'file', 'remove']))->save();
                $created = $created || $child->wasRecentlyCreated;
            }

            // Count after all removals so a replacement can be saved at the limit.
            if ($created && $item->$group()->count() > $limit) {
                throw ValidationException::withMessages([
                    $group => __('validation.max.array', [
                        'attribute' => __('validation.attributes.'.$group),
                        'max' => $limit,
                    ]),
                ]);
            }
        }
    }

    public function removeCategory(Request $request, Category $category)
    {
        DB::transaction(function () use ($request, $category) {
            Category::lockForUpdate()->findOrFail($category->id);
            if ($category->products()->exists()) {
                $request->validate(['replacement' => ['required', 'integer', 'exists:categories,id', Rule::notIn([$category->id])]]);
                $category->products()->update(['category_id' => $request->integer('replacement')]);
            }
            $category->delete();
        });

        return to_route('admin.index','categories')->with('success','បានលុបប្រភេទផលិតផល។');
    }
}
