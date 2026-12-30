<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Models\Category;
use App\Models\ProductionStep;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    public function test_each_admin_section_has_one_menu_group_and_an_active_editor_link(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $groups = config('admin.groups');
        $this->assertEqualsCanonicalizing(array_keys(AdminController::SECTIONS), array_merge(...array_values($groups)));

        foreach ($groups as $group => $sections) {
            foreach ($sections as $section) {
                $page = $this->get(route('admin.edit', $section))->assertOk();
                $page->assertSeeText(__('admin.purposes.'.$section));
                $nav = Str::between($page->getContent(), '<nav ', '</nav>');
                $this->assertSame(1, substr_count($nav, 'aria-current="page"'));
                $groupLabel = 'role="group" aria-label="'.e(__('admin.groups.'.$group)).'"';
                $this->assertSame(1, substr_count($nav, $groupLabel));
                $links = Str::betweenFirst($nav, $groupLabel, '</div>');
                $this->assertStringContainsString(__('admin.sections.'.$section), strip_tags($links));
                $this->assertStringContainsString('href="'.route('admin.index', $section).'" aria-current="page"', Str::squish($links));
            }
        }
    }

    public function test_activity_actions_and_site_settings_are_separated_by_purpose(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/production')->assertOk()->assertSee('បន្ថែមសកម្មភាព')
            ->assertDontSee('កែរូបភាពអំពីយើង')->assertDontSee('កែវីដេអូណែនាំ');
        $this->get('/admin/settings/edit')->assertOk()->assertSeeInOrder([
            'អត្តសញ្ញាណសិប្បកម្ម', 'name="brand"', 'name="logo"',
            'ព័ត៌មានទំនាក់ទំនង', 'name="phone"', 'name="telegram"',
            'ទីតាំង និងម៉ោងធ្វើការ', 'name="address"', 'name="hours"', 'name="map_url"',
        ], false);
    }

    public function test_summary_links_open_the_corresponding_product_lists(): void
    {
        $category = Category::create(['name' => 'Sauces', 'slug' => 'sauces']);
        $published = $category->products()->create(['name' => 'Pizza sauce', 'slug' => 'pizza', 'status' => 'published']);
        $category->products()->create(['name' => 'Chili sauce', 'slug' => 'chili', 'status' => 'draft']);
        $category->products()->create(['name' => 'Test sauce', 'slug' => 'test', 'status' => 'archived']);
        ProductionStep::create(['title' => 'Workshop clip', 'video' => 'tour.mp4', 'visible' => false]);

        $this->get('/admin/products?status=draft')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin')->assertOk()
            ->assertViewHas('counts', ['published' => 1, 'draft' => 1, 'production' => 1, 'certificates' => 0])
            ->assertSee('/admin/products?status=draft')->assertSee('/admin/products?status=published')
            ->assertSee('/admin/products/edit/'.$published->id)->assertSee('Workshop clip');
        $this->get('/admin/products?status=published')->assertOk()->assertSee('Pizza sauce')->assertDontSee('Chili sauce');
        $this->get('/admin/products?status=draft&q=sauce')->assertOk()
            ->assertSee('Chili sauce')->assertDontSee('Pizza sauce')->assertDontSee('Test sauce');
        $this->get('/admin/products?q[]=invalid')->assertBadRequest();
    }

    public function test_activity_search_distinguishes_video_covers_from_photos_and_retains_filters_on_page_two(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        ProductionStep::create(['title' => 'Team photo', 'path' => 'team.jpg', 'visible' => true]);
        ProductionStep::create(['title' => 'Team notes', 'visible' => true]);
        ProductionStep::create(['title' => 'Team hidden', 'video' => 'draft.webm', 'visible' => false]);
        ProductionStep::create(['title' => 'Workshop film', 'video' => 'workshop.mp4', 'visible' => true]);
        ProductionStep::create(['title' => 'Team film', 'path' => 'cover.jpg', 'video_url' => 'https://vimeo.com/123456', 'visible' => true]);
        foreach (range(1, 20) as $i) {
            ProductionStep::create(['title' => 'Team tour '.$i, 'video' => 'tour.mp4', 'visible' => true]);
        }

        $url = '/admin/production?q=Team&type=video&status=visible';
        $response = $this->get($url)->assertOk()->assertSee('Team film')
            ->assertDontSee('Team photo')->assertDontSee('Team hidden')->assertDontSee('Workshop film');
        $next = $response->viewData('items')->nextPageUrl();
        $response->assertSee($next);
        $this->get($next)->assertOk()->assertSee('Team tour 20')->assertDontSee('Team film')
            ->assertViewHas('type', 'video')->assertViewHas('status', 'visible')->assertViewHas('search', 'Team');
        $this->get('/admin/production?type=video&status=hidden')->assertOk()->assertSee('Team hidden')->assertDontSee('Team film');
        $this->get('/admin/production?type=photo')->assertOk()->assertSee('Team photo')->assertDontSee('Team film');
        $this->get('/admin/production?type=text')->assertOk()->assertSee('Team notes')->assertDontSee('Team photo');
        $this->get('/admin/video/edit')->assertOk()->assertSee('/admin/production?type=video');
    }
}
