<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            [
                'mayonnaise', 'ម៉ាយូនេសបន្ទាយឆ្មា', 'Banteaychmar Mayonnaise', 'mayo.jpg',
                'ម៉ាយូនេសសម្រាប់លាបនំប៉័ង លាយសាឡាត់ ឬធ្វើជាទឹកជ្រលក់សម្រាប់អាហារសម្រន់។',
                'សាកល្បងលាបម៉ាយូនេសលើនំប៉័ង រួចដាក់សាច់មាន់ ស្លឹកសាឡាត់ និងត្រសក់។ អ្នកក៏អាចលាយជាមួយទឹកក្រូចឆ្មាបន្តិច ដើម្បីធ្វើទឹកជ្រលក់សម្រាប់ដំឡូងបំពង។',
            ],
            [
                'pizza-sauce', 'ទឹកលាបភីហ្សាបន្ទាយឆ្មា', 'Banteaychmar Pizza Sauce', 'pizza.png',
                'ទឹកលាបសម្រាប់ធ្វើភីហ្សា ឬនំប៉័ងដុតជាមួយឈីស និងគ្រឿងផ្សំតាមចំណូលចិត្ត។',
                'លាបទឹកលើបាតភីហ្សាជាស្រទាប់ស្តើង ដោយទុកគែមជុំវិញបន្តិច។ បន្ថែមឈីស ផ្សិត និងម្ទេសប្លោក រួចដុតតាមរូបមន្តភីហ្សារបស់អ្នក។',
            ],
        ] as [$slug, $name, $english, $file, $description, $usage]) {
            DB::transaction(function () use ($slug, $name, $english, $file, $description, $usage) {
                if (Product::whereSlug($slug)->exists()) {
                    return;
                }
                $category = Category::firstOrCreate(['slug' => 'sauces'], ['name' => 'ទឹកជ្រលក់']);
                $product = $category->products()->create(compact('slug', 'name') + [
                    'summary' => "Demo · $english",
                    'description' => $description,
                    'usage_notes' => $usage,
                    'featured' => true,
                    'status' => 'draft',
                ]);
                $path = 'showcase/'.$slug.'-'.Str::random(40).'.'.pathinfo($file, PATHINFO_EXTENSION);
                if (! Storage::disk('local')->put($path, file_get_contents(resource_path('photos/'.$file)))) {
                    throw new \RuntimeException('Cannot store demo photo.');
                }
                $product->images()->create(['path' => $path, 'alt' => $name, 'sort_order' => $slug === 'mayonnaise' ? 2 : 0]);
                if ($slug === 'mayonnaise') {
                    $this->addMayonnaisePhotos($product);
                }
                $this->addCarton($product);
            });
        }
    }

    public function addCarton(Product $product): void
    {
        [$key, $alt] = match ($product->slug) {
            'mayonnaise' => ['mayo-carton', 'កេសម៉ាយូនេសបន្ទាយឆ្មា'],
            'pizza-sauce' => ['pizza-carton', 'កេសទឹកលាបភីហ្សាបន្ទាយឆ្មា'],
        };
        if ($product->images()->where('path', 'like', "showcase/{$key}-%")->exists()) {
            return;
        }
        $path = 'showcase/'.$key.'-'.Str::random(40).'.png';
        $order = $product->images()->max('sort_order') + 1;
        if (! Storage::disk('local')->put($path, file_get_contents(resource_path("photos/{$key}.png")))) {
            throw new \RuntimeException('Cannot store carton photo.');
        }
        $product->images()->create(['path' => $path, 'alt' => $alt, 'sort_order' => $order]);
    }

    public function addMayonnaisePhotos(Product $product): void
    {
        foreach ([
            ['mayo-pack', 'mayo_no.png', 'កញ្ចប់ម៉ាយូនេសបន្ទាយឆ្មា'],
            ['mayo-case', 'mayonaise-case.jpg', 'កេសម៉ាយូនេសបន្ទាយឆ្មា'],
        ] as $order => [$key, $filename, $alt]) {
            if ($product->images()->where('path', 'like', "showcase/{$key}-%")->exists()) {
                continue;
            }
            $path = 'showcase/'.$key.'-'.Str::random(40).'.'.pathinfo($filename, PATHINFO_EXTENSION);
            if (! Storage::disk('local')->put($path, file_get_contents(resource_path('images/'.$filename)))) {
                throw new \RuntimeException('Cannot store mayonnaise photo.');
            }
            $product->images()->create(['path' => $path, 'alt' => $alt, 'sort_order' => $order]);
        }
    }
}
