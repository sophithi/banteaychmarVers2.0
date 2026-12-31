<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\Product;
use App\Models\ProductionStep;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\LoginCaptcha;
use Database\Seeders\ShowcaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShowcaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function admin()
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_homepage_uses_the_public_showcase_view(): void
    {
        $this->get('/')->assertOk()->assertViewIs('site.pages.home');
    }

    public function test_homepage_links_to_products_and_shows_the_first_featured_pack(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        $product = $category->products()->create([
            'name' => 'House sauce', 'slug' => 'house-sauce', 'status' => 'published', 'featured' => true,
        ]);
        $product->images()->create(['path' => 'showcase/house.jpg']);
        $product->packs()->create(['label' => 'Large', 'amount' => 1500, 'unit' => 'g', 'sort_order' => 2]);
        $product->packs()->create([
            'label' => 'Regular', 'amount' => 860, 'unit' => 'ក្រាម', 'units_per_case' => 10, 'sort_order' => 1,
        ]);

        $home = $this->get('/')->assertOk()->assertSeeInOrder([
            'href="#featured-products"', 'href="#wholesale"', 'class="stage"', route('product', $product->slug),
            'id="featured-products"', '860 ក្រាម', '10 កញ្ចប់/កេស', 'id="production"', 'id="wholesale"',
            'class="pack-picker"', '860 ក្រាម', '1500 g',
        ], false);
        $this->assertStringNotContainsString('1500 g', explode('class="pack-picker"', $home->getContent())[0]);

        $product->update(['featured' => false]);
        $home = $this->get('/')->assertOk()->assertDontSee('#featured-products')
            ->assertSeeInOrder(['class="hero-actions"', route('products'), 'class="stage"', route('product', $product->slug)], false);
        $this->assertStringNotContainsString('860 ក្រាម', explode('class="pack-picker"', $home->getContent())[0]);
        $this->get('/wholesale')->assertSeeInOrder(['data-open-packs', 'class="pack-picker"', 'House sauce', '860 ក្រាម', '1500 g'], false);

        $product->update(['featured' => true, 'status' => 'draft']);
        $this->get('/')->assertOk()->assertDontSee('House sauce')->assertDontSee('/products/house-sauce')
            ->assertDontSee('860 ក្រាម')->assertDontSee('class="stage"', false);
        $this->actingAs($this->admin())->get('/')->assertOk()
            ->assertSee(route('admin.preview', $product))->assertDontSee('/products/house-sauce');
    }

    public function test_customer_sees_one_case_count_and_total_for_each_pack_size(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        $product = $category->products()->create([
            'name' => 'Mayonnaise', 'slug' => 'mayo', 'status' => 'published', 'featured' => true,
        ]);
        $product->packs()->createMany([
            ['label' => 'Old case', 'amount' => 10, 'unit' => 'កញ្ចប់', 'units_per_case' => 10],
            ['label' => 'Regular', 'amount' => '860.000', 'unit' => 'ក្រាម', 'units_per_case' => 10],
            ['label' => 'Small', 'amount' => '0.625', 'unit' => 'kg', 'units_per_case' => 10],
        ]);

        $this->get('/products/mayo')->assertOk()->assertDontSee('Old case')->assertSeeInOrder([
            'Regular', 'ក្នុង 1 កញ្ចប់', '860 ក្រាម', 'ក្នុង 1 កេស', '10 កញ្ចប់',
            'Small', '0.625 kg', '10 កញ្ចប់',
        ])->assertDontSee('សរុបក្នុង 1 កេស')->assertDontSee('8.6 គីឡូក្រាម')->assertDontSee('6.25 kg');
        $home = $this->get('/')->assertOk()->assertSee('860 ក្រាម/កញ្ចប់')
            ->assertDontSee('10 កញ្ចប់/កញ្ចប់')->assertDontSee('សរុបក្នុង 1 កេស');
        $this->assertSame(1, substr_count($home->getContent(), '10 កញ្ចប់/កេស'));
        $this->assertSame(3, $product->packs()->count());
    }

    public function test_packaging_does_not_guess_missing_sizes_or_multiply_a_case_by_itself(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        $product = $category->products()->create(['name' => 'Sauce', 'slug' => 'sauce', 'status' => 'published']);
        $product->packs()->createMany([
            ['label' => 'Wholesale', 'amount' => 10, 'unit' => 'packs', 'units_per_case' => 10],
            ['label' => 'Count only', 'units_per_case' => 5],
            ['label' => 'Single', 'amount' => '25.500', 'unit' => 'g'],
            ['label' => 'Other', 'amount' => 2, 'unit' => 'sachets', 'units_per_case' => 4],
            ['label' => 'Volume', 'amount' => 250, 'unit' => 'មីលីលីត្រ', 'units_per_case' => 6],
        ]);

        $response = $this->get('/products/sauce')->assertOk()->assertSeeInOrder([
            'Wholesale', '10 កញ្ចប់', 'Count only', '5 កញ្ចប់', 'Single', '25.5 g',
            'Other', '2 sachets', '4 កញ្ចប់', 'Volume', '250 មីលីលីត្រ', '6 កញ្ចប់',
        ])->assertDontSee('10 packs');
        $response->assertDontSee('សរុបក្នុង 1 កេស')->assertDontSee('1.5 លីត្រ');
    }

    public function test_customer_navigation_keeps_every_destination_and_only_offers_calls_with_a_phone(): void
    {
        $site = new SiteSetting;
        $header = $this->view('site.partials.header', compact('site'));
        $header->assertDontSee('tel:')->assertSee('aria-controls="links"', false);
        foreach (array_keys(config('pages')) as $page) {
            $header->assertSee('href="'.route($page).'"', false);
        }

        $site->phone = '+855 12 345 678';
        $this->view('site.partials.header', compact('site'))
            ->assertSee('href="tel:+85512345678"', false)
            ->assertSee('href="'.route('contact').'"', false);
    }

    public function test_footer_links_and_optional_business_contacts(): void
    {
        $site = new SiteSetting;
        $footer = $this->view('site.partials.footer', compact('site'));
        $footer->assertDontSee('footer-contact')->assertSee('href="#top"', false);
        foreach (array_keys(config('pages')) as $page) {
            $footer->assertSee('href="'.route($page).'"', false);
        }

        $site->fill(['hours' => '08:00–17:00', 'phone' => '+855 12 345 678']);
        $this->view('site.partials.footer', compact('site'))
            ->assertSee($site->hours)->assertSee('tel:+85512345678')
            ->assertDontSee('https://t.me/')->assertDontSee('បើកផែនទី');

        $site->fill(['telegram' => 'test_chat', 'address' => 'Workshop address',
            'map_url' => 'https://www.google.com/maps/place/test']);
        $product = new Product(['name' => 'Pizza Sauce']);
        $this->view('site.partials.footer', compact('site', 'product'))
            ->assertSee($site->chat($product->name))->assertSee($site->address)->assertSee($site->map_url);
    }

    private function photo()
    {
        return UploadedFile::fake()->createWithContent('pouch.jpg', file_get_contents(resource_path('photos/mayo.jpg')));
    }

    public function test_about_slides_use_distinct_published_cartons_and_keep_the_admin_photo_first(): void
    {
        $this->seed(ShowcaseSeeder::class);
        $mayo = Product::whereSlug('mayonnaise')->firstOrFail();
        $pizza = Product::whereSlug('pizza-sauce')->firstOrFail();
        $mayo->update(['status' => 'published']);
        $carton = $pizza->images()->where('path', 'like', 'showcase/pizza-carton-%')->firstOrFail();
        $url = route('media', ['image', $carton]);
        Storage::disk('local')->put('showcase/about.png', file_get_contents(resource_path('photos/mayo-carton.png')));
        $site = SiteSetting::create(['about_photo' => 'showcase/about.png']);
        $first = route('media', ['about_photo', $site]);

        $this->get('/about')->assertOk()->assertSee($first)->assertDontSee($url)->assertDontSee('story-controls');
        $pizza->update(['status' => 'published']);
        foreach (['/', '/about'] as $page) {
            $response = $this->get($page)->assertOk()
                ->assertSeeInOrder(['id="about-photos"', $first, $url, 'រូបភាពមុន', 'រូបភាពបន្ទាប់'], false);
            $this->assertSame(2, substr_count($response->getContent(), 'class="workshop"'));
        }

        $site->update(['video_url' => 'https://youtu.be/abcdefghijk']);
        $this->get('/')->assertSeeInOrder([
            'id="production"', 'youtube-nocookie.com', 'id="aboutus"', 'story-controls',
        ], false);
        $this->get('/about')->assertSee('story-controls');
        $pizza->update(['status' => 'archived']);
        $this->get('/about')->assertSee($first)->assertDontSee($url)->assertDontSee('story-controls');
    }

    public function test_wholesale_uses_the_published_products_cartons_and_pouches_on_both_pages(): void
    {
        $this->seed(ShowcaseSeeder::class);
        $mayo = Product::whereSlug('mayonnaise')->firstOrFail();
        $pizza = Product::whereSlug('pizza-sauce')->firstOrFail();
        $mayo->update(['status' => 'published']);
        $pizza->update(['status' => 'published']);
        $mayoCarton = $mayo->images->first(fn ($image) => $image->cartonStyle() === 'mayo');
        $pizzaCarton = $pizza->images->first(fn ($image) => $image->cartonStyle() === 'pizza');

        foreach (['/', '/wholesale'] as $page) {
            $response = $this->get($page)->assertOk()->assertDontSee('kraft-front');
            $response->assertSeeInOrder(['class="wrap trade-topics"', 'href="'.route('products').'"',
                'ទំហំកញ្ចប់', 'href="'.route('products').'"', 'ផលិតផលដែលមាន',
                'href="'.route('contact').'"', 'ជម្រើសដឹកជញ្ជូន'], false);
            foreach ([[$mayo, $mayoCarton], [$pizza, $pizzaCarton]] as [$product, $carton]) {
                $response->assertSeeInOrder(['id="wholesale"', route('media', ['image', $carton]),
                    route('media', ['image', $product->images->first()]), 'class="trade-bar"'], false);
            }
        }

        $pizza->update(['status' => 'archived']);
        $this->get('/wholesale')->assertOk()->assertSee('carton-mayo')->assertDontSee('carton-pizza');
        Storage::disk('local')->delete($mayoCarton->path);
        $this->get('/wholesale')->assertOk()->assertDontSee('trade-cartons')->assertSee('pouch mayo-pack');
    }

    public function test_replacing_a_carton_keeps_it_on_about_and_wholesale(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        $product = $category->products()->create(['name' => 'Mayo', 'slug' => 'mayonnaise', 'status' => 'published']);
        $oldPath = 'showcase/mayo-carton-old.png';
        Storage::disk('local')->put($oldPath, 'old');
        $carton = $product->images()->create(['path' => $oldPath]);
        $url = route('media', ['image', $carton]);

        $this->actingAs($this->admin())->post(route('admin.save', ['products', $product]), [
            'name' => $product->name, 'category_id' => $category->id, 'status' => 'published',
            'images' => [['id' => $carton->id, 'file' => $this->photo()]],
        ])->assertSessionHasNoErrors();
        $this->post('/admin/logout');
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($carton->refresh()->path);
        $this->assertSame('mayo', $carton->cartonStyle());
        $this->get('/wholesale')->assertOk()->assertSeeInOrder(['carton-mayo', $url]);
        $this->get('/about')->assertOk()->assertSeeInOrder(['class="workshop"', $url], false);
    }

    public function test_social_links_are_editable_and_only_appear_on_contact_page(): void
    {
        $this->actingAs($this->admin())->get('/admin/settings/edit')->assertOk()
            ->assertSee('name="facebook_url"', false)->assertSee('name="youtube_url"', false);
        $this->post('/admin/settings/save', [
            'brand' => 'Test', 'facebook_url' => 'https://facebook.com.example.org/page',
            'youtube_url' => 'https://youtube.com/watch?v=example',
        ])->assertSessionHasErrors(['facebook_url', 'youtube_url']);

        $facebook = 'https://www.facebook.com/example';
        $youtube = 'https://www.youtube.com/@example';
        $this->post('/admin/settings/save', [
            'brand' => 'Test', 'facebook_url' => $facebook, 'youtube_url' => $youtube,
        ])->assertSessionHasNoErrors();
        $contact = $this->get('/contact')->assertOk()->getContent();
        foreach ([$facebook, $youtube] as $url) {
            $this->assertSame(1, substr_count($contact, 'href="'.$url.'"'));
        }
        $this->get('/')->assertOk()->assertDontSee($facebook)->assertDontSee($youtube);
        $this->post('/admin/settings/save', [
            'brand' => 'Test', 'facebook_url' => '', 'youtube_url' => $youtube,
        ])->assertSessionHasNoErrors();
        $this->get('/contact')->assertOk()->assertDontSee($facebook)->assertSee($youtube);
    }

    public function test_site_settings_can_be_saved_after_the_auto_increment_counter_advances(): void
    {
        SiteSetting::create(['brand' => 'Old brand'])->delete();
        $this->actingAs($this->admin());
        $this->post('/admin/settings/save', ['brand' => 'New brand', 'logo' => $this->photo()])->assertSessionHasNoErrors();
        $this->post('/admin/about/save', ['about' => 'Workshop overview'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('site_settings', 1);
        $logo = route('media', ['logo', SiteSetting::sole()]);
        $this->post('/admin/logout');
        $this->get('/about')->assertOk()->assertSee('New brand')->assertSee('Workshop overview')->assertSee($logo);
        $this->get($logo)->assertOk();
    }

    public function test_admin_creates_previews_publishes_then_hides_a_product(): void
    {
        $admin = $this->admin();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/register')->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs($admin)->post('/admin/categories/save', ['name' => 'Sauces', 'slug' => 'sauces'])->assertSessionHasNoErrors();
        $category = Category::firstOrFail();
        $fields = ['name' => 'Chili', 'slug' => 'chili', 'category_id' => $category->id, 'status' => 'draft', 'featured' => 1];
        $this->post('/admin/products/save', $fields + [
            'images' => [['file' => $this->photo(), 'alt' => 'Pouch', 'sort_order' => 1]],
            'packs' => [['label' => 'Test pack', 'amount' => 10, 'unit' => 'ml', 'units_per_case' => 4]],
        ])->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $photo = $product->images->first();
        $media = '/media/image/'.$photo->id;
        $preview = '/admin/products/'.$product->id.'/preview';
        $this->get($preview)->assertOk()->assertSee('Chili')->assertSeeInOrder(['10 ml', 'ក្នុង 1 កេស', '4 កញ្ចប់'])->assertDontSee('40 ml');
        $this->get($media)->assertOk();
        $this->post('/admin/logout');
        $this->get($preview)->assertRedirect('/admin/login');
        $this->get('/products/chili')->assertNotFound();
        $this->get($media)->assertNotFound();
        $this->get('/')->assertDontSee('Chili');
        $fields['status'] = 'published';
        unset($fields['slug']);
        $fields['name'] = 'Chili sauce';
        $this->actingAs($admin)->post('/admin/products/save/'.$product->id, $fields)->assertSessionHasNoErrors();
        $this->post('/admin/logout');
        foreach (['/', '/products', '/products/chili'] as $path) {
            $this->get($path)->assertOk()->assertSee('Chili sauce');
        }
        $this->get($media)->assertOk();
        $other = $category->products()->create(['name' => 'New sauce', 'slug' => 'new', 'status' => 'published']);
        $this->get('/products/new')->assertSee('Chili sauce');
        foreach (['draft', 'archived'] as $status) {
            $fields['status'] = $status;
            $this->actingAs($admin)->post('/admin/products/save/'.$product->id, $fields)->assertSessionHasNoErrors();
            $this->post('/admin/logout');
            foreach (['/', '/products', '/products/new'] as $path) {
                $this->get($path)->assertOk()->assertDontSee('Chili sauce');
            }
            $this->get('/products/chili')->assertNotFound();
            $this->get($media)->assertNotFound();
        }
        $this->actingAs($admin)->post('/admin/products/save/'.$product->id, $fields + ['images' => [['id' => $photo->id, 'file' => $this->photo()]]])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($photo->path);
        Storage::disk('local')->assertExists($photo->fresh()->path);
    }

    public function test_category_buttons_and_english_product_search(): void
    {
        $this->seed(ShowcaseSeeder::class);
        $mayo = Category::create(['name' => 'Mayonnaise', 'slug' => 'mayo']);
        Product::whereSlug('mayonnaise')->update(['category_id' => $mayo->id, 'status' => 'published']);
        $this->get('/products')->assertDontSee('សម្អាតតម្រង');
        $this->get('/products?q=mayonnaise')->assertOk()->assertSee('/products/mayonnaise')->assertSee('សម្អាតតម្រង')
            ->assertDontSee('value="sauces"', false);
        $this->get('/products?q=Pizza')->assertDontSee('/products/pizza-sauce');
        Product::whereSlug('pizza-sauce')->update(['status' => 'published']);
        $this->get('/products?category=mayo')->assertSee('/products/mayonnaise')->assertDontSee('/products/pizza-sauce');
        $this->get('/products?category=sauces&q=Pizza+Sauce')->assertSee('/products/pizza-sauce')->assertDontSee('/products/mayonnaise');
        $this->get('/products?category=sauces&q=Mayonnaise')->assertDontSee('/products/mayonnaise');
    }

    public function test_stale_page_links_return_to_the_last_available_page(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        foreach (range(1, 10) as $i) {
            $category->products()->create(['name' => 'Sauce '.$i, 'slug' => 'sauce-'.$i, 'status' => 'published']);
        }

        $this->get('/products?q=Sauce&category=sauces&page=3')
            ->assertRedirect('/products?q=Sauce&category=sauces&page=2');
        $this->followingRedirects()->get('/products?q=Sauce&category=sauces&page=3')
            ->assertOk()->assertSee('Sauce 10')->assertSee('2 / 2');
        $this->followingRedirects()->get('/products?q=missing&page=3')
            ->assertOk()->assertSee('រកមិនឃើញ')->assertDontSee('3 / 1');
        $this->actingAs($this->admin())->followingRedirects()->get('/admin/products?page=2')
            ->assertOk()->assertSee('Sauce 10');
    }

    public function test_product_editor_keeps_pack_sizes_and_photo_order_across_validation_and_save(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        $product = $category->products()->create(['name' => 'Mayonnaise', 'slug' => 'mayo']);
        $pack = $product->packs()->create(['label' => 'Regular', 'amount' => 860, 'unit' => 'g', 'units_per_case' => 10]);
        $carton = $product->images()->create(['path' => 'carton.jpg', 'sort_order' => 0]);
        $pouch = $product->images()->create(['path' => 'pouch.jpg', 'sort_order' => 1]);
        $edit = route('admin.edit', ['products', $product]);
        $save = route('admin.save', ['products', $product]);
        $fields = [
            'name' => 'Mayonnaise', 'status' => 'published', 'category_id' => $category->id,
            'images' => [['id' => $carton->id, 'sort_order' => 1], ['id' => $pouch->id, 'sort_order' => 0]],
            'packs' => [
                ['id' => $pack->id, 'label' => 'Regular', 'amount' => '860.000', 'unit' => 'g', 'units_per_case' => 10, 'sort_order' => 1],
                ['label' => 'Small', 'amount' => '0.625', 'unit' => 'kg', 'units_per_case' => 0, 'sort_order' => 0],
            ],
        ];

        $this->actingAs($this->admin())->post($save, $fields)->assertRedirect($edit)
            ->assertSessionHasErrors('packs.1.units_per_case');
        $this->assertTrue($product->images()->first()->is($carton));
        $this->get($edit)->assertOk()->assertSee('data-move="first"', false)
            ->assertSee('name="images[1][sort_order]"', false)
            ->assertSee('name="packs[0][amount]" value="860"', false)
            ->assertSee('name="packs[1][amount]" value="0.625"', false);

        $fields['packs'][1]['units_per_case'] = 8;
        $this->post($save, $fields)->assertRedirect($edit)->assertSessionHasNoErrors();
        $this->assertTrue($product->images()->first()->is($pouch));
        $this->assertSame(['Small', 'Regular'], $product->packs()->pluck('label')->all());
        $this->assertSame(10, $pack->fresh()->units_per_case);
        $this->get($edit)->assertOk()->assertSeeInOrder([
            route('media', ['image', $pouch]), route('media', ['image', $carton]),
            'value="Small"', 'value="0.625"', 'value="Regular"', 'value="860"',
        ], false);
    }

    public function test_product_removals_survive_validation_and_ignore_discarded_values(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        $product = $category->products()->create(['name' => 'Sauce', 'slug' => 'sauce']);
        $pack = $product->packs()->create(['label' => 'Case']);
        $image = $product->images()->create(['path' => 'showcase/old.jpg']);
        Storage::disk('local')->put($image->path, 'old');
        $save = route('admin.save', ['products', $product]);
        $edit = route('admin.edit', ['products', $product]);
        $fields = [
            'category_id' => $category->id, 'status' => 'draft',
            'packs' => [['id' => $pack->id, 'amount' => 'invalid', 'remove' => '1']],
            'images' => [['id' => $image->id, 'sort_order' => -1, 'remove' => '1']],
        ];

        $this->actingAs($this->admin())->from($edit)->post($save, $fields)
            ->assertRedirect($edit)->assertSessionHasErrors('name')
            ->assertSessionDoesntHaveErrors(['packs.0.amount', 'images.0.sort_order']);
        Storage::disk('local')->assertExists($image->path);
        $this->assertModelExists($pack);
        $html = $this->get($edit)->assertOk()->getContent();
        foreach (['images', 'packs'] as $group) {
            $this->assertMatchesRegularExpression('/name="'.$group.'\[0\]\[remove\]"\s+data-remove\s+checked\b/', $html);
        }
        $this->post($save, $fields + ['name' => 'Sauce'])->assertSessionHasNoErrors();
        $this->assertModelMissing($pack);
        $this->assertModelMissing($image);
        Storage::disk('local')->assertMissing($image->path);
    }

    public function test_automatic_slugs_can_be_saved_again_and_zero_is_a_valid_slug(): void
    {
        $name = str_repeat('a', 134).' product';
        $this->actingAs($this->admin())->post('/admin/categories/save', ['name' => $name])
            ->assertSessionHasNoErrors();
        $category = Category::firstOrFail();
        $this->post('/admin/categories/save/'.$category->id, ['name' => $name, 'slug' => $category->slug])
            ->assertSessionHasNoErrors();
        $this->post('/admin/categories/save', ['name' => 'Zero', 'slug' => '0'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Zero', 'slug' => '0']);
    }

    public function test_zero_id_does_not_create_a_new_record(): void
    {
        $this->actingAs($this->admin())->get('/admin/categories/edit/0')->assertNotFound();
        $this->post('/admin/categories/save/0', ['name' => 'Sauces'])->assertNotFound();
        $this->get('/admin/settings/edit/0')->assertNotFound();
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_pack_limit_counts_saved_rows_and_failed_saves_restore_original_media(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        $product = $category->products()->create(['name' => 'Sauce', 'slug' => 'sauce']);
        $image = $product->images()->create(['path' => 'showcase/old.jpg']);
        $disk = Storage::disk('local');
        $disk->put($image->path, 'original');
        $packs = [];
        foreach (range(1, 50) as $i) {
            $packs[] = $product->packs()->create(['label' => 'Pack '.$i])->only('id', 'label');
        }
        $save = route('admin.save', ['products', $product]);
        $fields = ['name' => 'Changed', 'category_id' => $category->id, 'status' => 'draft'];
        $this->actingAs($this->admin())->post($save, $fields + [
            'images' => [['id' => $image->id, 'file' => $this->photo()]],
            'packs' => [['label' => 'Extra']],
        ])->assertSessionHasErrors('packs');
        $this->assertSame('Sauce', $product->fresh()->name);
        $this->assertSame($image->path, $image->fresh()->path);
        $this->assertSame([$image->path], $disk->allFiles());

        $packs[0]['remove'] = 1;
        $packs[] = ['label' => 'Replacement'];
        $this->post($save, $fields + ['packs' => $packs])->assertSessionHasNoErrors();
        $this->assertSame(50, $product->packs()->count());
        $this->assertDatabaseHas('product_packagings', ['label' => 'Replacement']);
        $this->assertDatabaseMissing('product_packagings', ['label' => 'Pack 1']);
    }

    public function test_food_photos_are_separate_from_product_cards_and_galleries(): void
    {
        $this->seed(ShowcaseSeeder::class);
        $this->get('/')->assertDontSee('id="serving-ideas"', false);
        Product::query()->update(['status' => 'published']);
        $mayo = Product::whereSlug('mayonnaise')->firstOrFail();
        $cover = $mayo->images()->firstOrFail();
        $this->get('/')->assertOk()->assertSeeInOrder([
            'id="featured-products"', '/media/image/'.$cover->id, 'id="serving-ideas"',
            '/products/mayonnaise', 'images/servings/burger.webp', '/products/pizza-sauce', 'images/servings/pizza.webp',
        ], false);
        foreach (['/products', '/products/mayonnaise', '/products/pizza-sauce'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('images/servings/')->assertSee('/media/image/'.$cover->id);
        }
        $this->get('/products/mayonnaise')->assertSee('id="main-photo" data-pack="mayo-pack"', false)
            ->assertSee('/media/image/'.$mayo->images[1]->id)->assertSee('data-pack="custom"', false);
        $this->get('/products/pizza-sauce')->assertSee('id="main-photo" data-pack="pizza"', false)
            ->assertSee('data-pack="custom"', false);
        $cover->update(['path' => 'showcase/custom.png']);
        $this->get('/products')->assertSee('catalog-original')->assertSee('/media/image/'.$cover->id);
        $this->get('/')->assertSee('images/servings/burger.webp');
    }

    public function test_dishes_only_link_to_published_products_even_without_a_cover(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        $chili = $category->products()->create([
            'name' => 'Chili', 'slug' => 'chili-sauce', 'status' => 'published',
        ]);
        $this->get('/products/chili-sauce')->assertOk()->assertDontSee('images/servings/')
            ->assertSee('មិនទាន់មានរូបភាព')->assertDontSee('id="main-photo"', false);
        foreach (['/', '/about'] as $page) {
            $this->get($page)->assertOk()->assertSee('/products/chili-sauce')->assertSee('images/servings/fries.webp');
        }
        $photo = $chili->images()->create(['path' => 'showcase/original.png']);
        $this->get('/products')->assertDontSee('images/servings/fries.webp')->assertSee('/media/image/'.$photo->id);
        $chili->update(['status' => 'archived']);
        foreach (['/', '/about'] as $page) {
            $this->get($page)->assertDontSee('id="serving-ideas"', false)->assertDontSee('/products/chili-sauce');
        }
    }

    public function test_demo_search_ordering_and_reassignment(): void
    {
        $this->seed(ShowcaseSeeder::class);
        $this->seed(ShowcaseSeeder::class);
        $this->assertSame(2, Product::count());
        $this->assertSame(0, Product::published()->count());
        $images = Product::whereSlug('mayonnaise')->firstOrFail()->images;
        $this->assertCount(4, $images);
        $this->assertSame(file_get_contents(resource_path('photos/mayo-carton.png')), Storage::disk('local')->get($images[3]->path));
        $pizzaPhotos = Product::whereSlug('pizza-sauce')->firstOrFail()->images;
        $this->assertCount(2, $pizzaPhotos);
        $this->assertSame(file_get_contents(resource_path('photos/pizza-carton.png')), Storage::disk('local')->get($pizzaPhotos[1]->path));
        $this->assertSame('mayo-pack', $images[0]->pouchStyle());
        $this->assertSame(file_get_contents(resource_path('images/mayo_no.png')), Storage::disk('local')->get($images[0]->path));
        $this->assertSame(file_get_contents(resource_path('images/mayonaise-case.jpg')), Storage::disk('local')->get($images[1]->path));
        $pack = '/media/image/'.$images[0]->id;
        $case = '/media/image/'.$images[1]->id;
        $pizza = '/media/image/'.$pizzaPhotos[0]->id;
        $this->get('/')->assertOk()->assertDontSee('/media/image/')->assertDontSee('class="stage"', false);
        $this->actingAs($this->admin())->get('/')->assertOk()->assertSee('មើលសេចក្ដីព្រាង')
            ->assertSee($pack)->assertSee($pizza)->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/admin/logout');
        $this->get($pack)->assertNotFound();
        $this->get($case)->assertNotFound();
        Product::query()->update(['status' => 'published']);
        $this->get('/')->assertSee($pack)->assertSee($pizza)->assertDontSee('មើលសេចក្ដីព្រាង');
        $this->get('/products/mayonnaise')->assertSeeInOrder([$pack, $case]);
        $new = Category::create(['name' => 'Other', 'slug' => 'other']);
        $old = Category::whereSlug('sauces')->firstOrFail();
        $new->products()->create(['name' => 'Other item', 'slug' => 'other', 'status' => 'published']);
        $this->get('/products?category=sauces&q='.urlencode('ម៉ាយូ'))->assertOk()->assertSee('Banteaychmar Mayonnaise')->assertDontSee('Pizza Sauce')->assertDontSee('Other item');
        $this->get('/products?category=other')->assertSee('Other item')->assertDontSee('Pizza Sauce');
        $this->get('/products?q=missing')->assertSee('រកមិនឃើញ');
        $this->actingAs($this->admin())->delete('/admin/categories/'.$old->id)->assertSessionHasErrors('replacement');
        $this->delete('/admin/categories/'.$old->id, ['replacement' => $new->id])->assertSessionHasNoErrors();
        $this->assertSame(3, $new->products()->count());
    }

    public function test_site_fields_and_upload_visibility(): void
    {
        foreach (['about', 'production', 'certificates', 'faq', 'contact', 'wholesale'] as $path) {
            $this->get('/'.$path)->assertOk()->assertDontSee('t.me/')->assertDontSee('tel:')->assertDontSee('google.com/maps');
        }
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/settings/save', [
            'brand' => 'Workshop', 'telegram' => 'https://invalid.test', 'map_url' => 'https://evil.test/maps/',
        ])->assertSessionHasErrors(['telegram', 'map_url']);
        $this->post('/admin/video/save', ['video_url' => 'https://youtube.com.evil.test/'])->assertSessionHasErrors('video_url');
        $this->post('/admin/video/save', ['video_url' => 'https://youtu.be/abcdefghijk'])->assertSessionHasNoErrors();
        $this->post('/admin/settings/save', [
            'brand' => 'Workshop', 'telegram' => 'test_chat', 'phone' => '+855 12345678', 'map_url' => 'https://www.google.com/maps/place/test',
        ])->assertSessionHasNoErrors();
        $this->post('/admin/certificates/save', ['title' => 'Test', 'path' => UploadedFile::fake()->createWithContent('image.jpg', 'invalid')])->assertSessionHasErrors('path');
        $this->post('/admin/certificates/save', ['title' => 'Test document', 'path' => $this->photo()])->assertSessionHasNoErrors();
        $this->post('/admin/production/save', ['title' => 'Test step', 'path' => $this->photo()])->assertSessionHasNoErrors();
        $this->post('/admin/logout');
        $this->get('/contact')->assertSee('tel:+85512345678')->assertSee('https://t.me/test_chat')->assertSee('google.com/maps/place/test');
        $this->get('/production')->assertSee('youtube-nocookie.com/embed/abcdefghijk')->assertDontSee('Test step');
        $this->get('/certificates')->assertDontSee('Test document');
        $this->get('/')->assertDontSee('Test document')->assertDontSee('/media/certificate/');
        foreach (['certificate' => Certificate::firstOrFail(), 'step' => ProductionStep::firstOrFail()] as $kind => $entry) {
            $this->get('/media/'.$kind.'/'.$entry->id)->assertNotFound();
            $entry->update(['visible' => true]);
            $this->get('/media/'.$kind.'/'.$entry->id)->assertOk();
        }
    }

    public function test_product_forms_and_details_omit_allergens_and_preserve_existing_values(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        $fields = ['name' => 'Sauce', 'category_id' => $category->id, 'status' => 'published',
            'storage' => 'Storage instructions', 'ingredients' => 'Ingredient list'];
        $product = Product::create($fields + ['slug' => 'sauce', 'allergens' => 'Existing allergen text']);

        $this->get('/products/sauce')->assertOk()->assertSee($fields['storage'])->assertSee($fields['ingredients'])
            ->assertDontSee('Existing allergen text')->assertDontSee('អាឡែស៊ី');
        $this->actingAs($this->admin());
        foreach (['/admin/products/edit', '/admin/products/edit/'.$product->id] as $url) {
            $this->get($url)->assertOk()->assertSee('name="storage"', false)->assertSee('name="ingredients"', false)
                ->assertDontSee('name="allergens"', false)->assertDontSee('Existing allergen text');
        }
        $this->post('/admin/products/save/'.$product->id, $fields + ['allergens' => 'Ignored'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Existing allergen text', $product->fresh()->allergens);
    }

    public function test_admin_uses_khmer_labels_and_validation_without_changing_status_values(): void
    {
        $this->get('/admin/login')->assertSee('ចូលផ្ទាំងគ្រប់គ្រង')->assertSee('ពាក្យសម្ងាត់');
        $this->actingAs($this->admin())->get('/admin/products/edit')
            ->assertSee('ប្រភេទផលិតផល')->assertSee('រក្សាទុកការកែប្រែ')
            ->assertSee('value="published"', false)->assertSee('បានផ្សព្វផ្សាយ');
        $this->post('/admin/products/save', [])->assertSessionHasErrors([
            'name' => 'សូមបំពេញ «ឈ្មោះ»។',
        ]);
    }

    public function test_forms_and_login(): void
    {
        $admin = $this->admin();
        $id = $this->get('/admin/login')->assertOk()->viewData('captcha')['id'];
        $this->post('/admin/login', [
            'email' => $admin->email, 'password' => 'password',
            'captcha_id' => $id, 'captcha' => session(LoginCaptcha::SESSION_KEY.'.'.$id.'.code'),
        ])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk();
        foreach (array_keys(AdminController::SECTIONS) as $section) {
            $this->get('/admin/'.$section.'/edit')->assertOk();
        }
        $this->post('/admin/logout');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'bad']);
        }
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'bad'])->assertTooManyRequests();
    }

    public function test_pagination_faq_and_pdf(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        foreach (range(1, 11) as $i) {
            $category->products()->create(['name' => 'Sample '.$i, 'slug' => 'sample-'.$i, 'status' => 'published']);
        }
        $this->get('/products?q=Sample&category=sauces')->assertSee('page=2')->assertDontSee('Sample 11');
        $this->get('/products?q=Sample&category=sauces&page=2')->assertSee('Sample 11');
        $this->get('/products?q=%25')->assertSee('រកមិនឃើញ');
        $this->actingAs($this->admin())->post('/admin/faq/save', [
            'question' => 'What size?', 'answer' => 'See product details.', 'page' => 'products', 'visible' => 1,
        ])->assertSessionHasNoErrors();
        $this->post('/admin/certificates/save', [
            'title' => 'PDF fixture', 'visible' => 1,
            'path' => UploadedFile::fake()->createWithContent('fixture.pdf', "%PDF-1.4\n%%EOF"),
        ])->assertSessionHasNoErrors();
        $this->post('/admin/logout');
        $this->get('/faq')->assertSee('What size?')->assertSee('See product details.');
        foreach (['/', '/certificates'] as $page) {
            $this->get($page)->assertSee('PDF fixture')->assertSee('/media/certificate/1')
                ->assertSee('data-preview-pdf', false);
        }
        $this->get('/media/certificate/1')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}
