<?php

namespace Tests\Feature;

use App\Models\ProductionStep;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityGalleryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_opening_a_save_url_returns_to_the_editor_without_writing(): void
    {
        $save = '/admin/production/save';
        $edit = '/admin/production/edit';
        $this->get($save)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($save)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get($save.'?title=Unexpected&visible=1')->assertRedirect($edit);
        $this->assertDatabaseCount('production_steps', 0);
        $this->get($edit)->assertOk()->assertSee('method="post"', false)
            ->assertSee('action="'.url($save).'"', false);

        $response = $this->post($save, ['title' => 'Team photo', 'path' => UploadedFile::fake()->createWithContent(
            'cover.jpg', file_get_contents(resource_path('photos/mayo.jpg'))
        )])->assertSessionHasNoErrors();
        $activity = ProductionStep::sole();
        $response->assertRedirect($edit.'/'.$activity->id);
        $this->get($save.'/'.$activity->id.'?title=Unexpected')->assertRedirect($edit.'/'.$activity->id);
        $this->get($edit.'/'.$activity->id)->assertOk()->assertSee('Team photo');
        $this->assertSame('Team photo', ProductionStep::sole()->title);
    }

    public function test_invalid_activity_submissions_return_to_the_correct_form_even_with_a_save_referrer(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $activity = ProductionStep::create(['title' => 'Original']);
        foreach (['', '/'.$activity->id] as $suffix) {
            $save = '/admin/production/save'.$suffix;
            $edit = '/admin/production/edit'.$suffix;
            $this->from($save)->post($save, ['title' => 'Edited', 'video_url' => 'invalid'])
                ->assertRedirect($edit)->assertSessionHasErrors('video_url')->assertSessionHasInput('title', 'Edited');
            $this->get($edit)->assertOk()->assertSee('Edited')->assertSee('role="alert"', false);
        }
        $this->assertSame('Original', ProductionStep::sole()->title);
    }

    public function test_video_without_a_cover_is_listed_on_about_and_hidden_items_have_an_admin_only_preview(): void
    {
        SiteSetting::create(['about_photo' => 'about.jpg', 'video_url' => 'https://youtu.be/abcdefghijk']);
        $public = ProductionStep::create(['title' => 'Team outing', 'video_url' => 'https://vimeo.com/123456', 'visible' => true]);
        $hidden = ProductionStep::create(['title' => 'Draft event', 'video' => 'draft.webm', 'visible' => false]);
        $preview = route('admin.activity-preview', $hidden);
        $this->get('/about')->assertOk()->assertSee('/production#step-'.$public->id)
            ->assertSee('Team outing')->assertDontSee('Draft event')->assertDontSee('/media/step/'.$public->id);
        $this->get('/production')->assertDontSee('Draft event');
        $this->get($preview)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($preview)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/production')->assertOk()->assertSee($preview)->assertSee('activity-thumbnail');
        $this->get(route('admin.edit', ['production', $hidden]))->assertOk()->assertSee($preview);
        $this->get($preview)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Draft event')->assertSee('/media/activity-video/'.$hidden->id)
            ->assertDontSee('Team outing')->assertDontSee('youtube-nocookie.com')->assertDontSee('/media/about_photo/');
    }

    public function test_gallery_keeps_photos_and_notes_and_orders_multiple_videos(): void
    {
        $this->get('/production')->assertOk()->assertSee('មិនទាន់មានរូបភាព ឬវីដេអូសកម្មភាពទេ');
        SiteSetting::create(['about_photo' => 'about.jpg', 'video_url' => 'https://youtu.be/abcdefghijk']);
        $photo = ProductionStep::create(['title' => 'Team photo', 'path' => 'team.jpg', 'visible' => true, 'sort_order' => 2]);
        ProductionStep::create(['title' => 'Workshop notes', 'visible' => true, 'sort_order' => 3]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/production/edit')->assertOk()->assertSee('name="path"', false)
            ->assertSee('name="video_url"', false)->assertSee('name="video"', false);
        $this->post('/admin/production/save', [
            'title' => 'Workshop tour', 'video_url' => 'https://vimeo.com/123456', 'sort_order' => 1, 'visible' => 1,
        ])->assertSessionHasNoErrors();
        $this->post('/admin/production/save', [
            'title' => 'Packing film', 'video_url' => 'https://www.youtube.com/watch?v=qwertyuiop1', 'visible' => 1,
        ])->assertSessionHasNoErrors();
        $this->post('/admin/logout');

        $this->get('/production')->assertOk()->assertSee('សកម្មភាពសិប្បកម្ម')->assertDontSee('ជំហានទី')
            ->assertSeeInOrder(['youtube-nocookie.com/embed/abcdefghijk', 'youtube-nocookie.com/embed/qwertyuiop1',
                'player.vimeo.com/video/123456', '/media/step/'.$photo->id, 'Workshop notes', '/media/about_photo/1'])
            ->assertSee('data-filter="video"', false)->assertSee('data-filter="photo"', false);
        $this->get('/about')->assertOk()->assertSee('/production#step-'.$photo->id);
    }

    public function test_home_shows_ordered_public_media_without_an_introduction_video(): void
    {
        $this->get('/')->assertOk()->assertSee('id="production"', false)->assertSee(route('production'));
        $hidden = ProductionStep::create(['title' => 'Private recording', 'video' => 'private.mp4', 'visible' => false]);
        ProductionStep::create(['title' => 'Workshop notes', 'visible' => true]);
        ProductionStep::create(['title' => 'Fourth item', 'path' => 'four.jpg', 'visible' => true, 'sort_order' => 4]);
        $clip = ProductionStep::create(['title' => 'Packing video', 'video' => 'packing.mp4', 'visible' => true, 'sort_order' => 2]);
        $photo = ProductionStep::create(['title' => 'Choosing ingredients', 'path' => 'prep.jpg', 'visible' => true, 'sort_order' => 1]);
        ProductionStep::create(['title' => 'Tour video', 'video_url' => 'https://vimeo.com/123456', 'visible' => true, 'sort_order' => 3]);

        $this->get('/')->assertOk()->assertDontSee('class="hero-production"', false)->assertSeeInOrder([
            'id="links"', 'href="#production"', 'ការផលិត', 'class="hero-actions"',
            'id="production"', 'ការផលិត និងសកម្មភាព',
            route('production'), '/media/step/'.$photo->id, 'Choosing ingredients',
            '/media/activity-video/'.$clip->id, 'Packing video', 'player.vimeo.com/video/123456',
            'class="activity-viewer"', 'id="aboutus"', 'href="#production"', 'id="wholesale"',
        ], false)->assertDontSee('Private recording')->assertDontSee('/media/activity-video/'.$hidden->id)
            ->assertDontSee('Workshop notes')->assertDontSee('Fourth item');
        $this->get('/production')->assertOk()->assertSee('Fourth item')->assertSee('Workshop notes');
    }

    public function test_customer_galleries_share_a_viewer_and_respect_custom_video_covers(): void
    {
        $photo = ProductionStep::create(['title' => 'Kitchen', 'path' => 'kitchen.jpg', 'visible' => true]);
        $clip = ProductionStep::create(['title' => 'Delivery', 'video' => 'delivery.mp4', 'visible' => true]);
        $covered = ProductionStep::create([
            'title' => 'Packing', 'path' => 'poster.jpg', 'video' => 'packing.mp4', 'visible' => true,
        ]);

        foreach (['/', '/production'] as $url) {
            $response = $this->get($url)->assertOk()->assertSeeInOrder([
                'id="step-'.$photo->id.'"', 'class="activity-photo"',
                'id="step-'.$clip->id.'"', 'preload="none" muted playsinline', 'class="activity-duration"',
                'id="step-'.$covered->id.'"', 'poster="'.route('media', ['step', $covered]).'"',
                'class="activity-viewer"', 'data-fullscreen', 'class="viewer-thumbs"',
            ], false);
            $this->assertSame(1, substr_count($response->getContent(), 'class="activity-viewer"'));
            $this->assertSame(1, substr_count($response->getContent(), 'class="activity-duration"'));
        }
    }

    public function test_home_pairs_the_video_player_with_a_separate_public_photo_gallery(): void
    {
        SiteSetting::create(['video' => 'intro.mp4']);
        $this->get('/')->assertOk()->assertSee('intro-player')->assertDontSee('production-pair');

        ProductionStep::create(['title' => 'Hidden photo', 'path' => 'hidden.jpg', 'visible' => false]);
        ProductionStep::create(['title' => 'Preparation', 'path' => 'prep.jpg', 'visible' => true]);
        $this->get('/')->assertOk()->assertSeeInOrder(['production-pair', 'intro-player', '/media/video/1',
            'production-photos', 'Preparation'])->assertDontSee('photo-navigation')->assertDontSee('Hidden photo');

        ProductionStep::create(['title' => 'Delivery', 'path' => 'delivery.jpg', 'visible' => true, 'sort_order' => 2]);
        ProductionStep::create(['title' => 'Packing', 'path' => 'packing.jpg', 'visible' => true, 'sort_order' => 1]);
        ProductionStep::create(['title' => 'Team', 'path' => 'team.jpg', 'visible' => true, 'sort_order' => 3]);
        $this->get('/')->assertOk()->assertSeeInOrder(['Preparation', 'Packing', 'Delivery',
            'photo-navigation', 'រូបភាពមុន', 'រូបភាពបន្ទាប់'])->assertDontSee('Hidden photo')->assertDontSee('Team');
        $this->get('/production')->assertOk()->assertSee('Team')->assertDontSee('photo-navigation');
    }

    public function test_home_playlist_keeps_the_introduction_first_then_distinct_public_videos_in_display_order(): void
    {
        $site = SiteSetting::create(['video_url' => 'https://youtu.be/abcdefghijk']);
        ProductionStep::create(['title' => 'Duplicate', 'video_url' => 'https://www.youtube.com/watch?v=abcdefghijk', 'visible' => true]);
        ProductionStep::create(['title' => 'Hidden film', 'video' => 'hidden.mp4', 'visible' => false]);
        ProductionStep::create(['title' => 'Still photo', 'path' => 'photo.jpg', 'visible' => true, 'sort_order' => 4]);
        $this->get('/')->assertOk()->assertDontSee('class="intro-navigation"', false)
            ->assertSeeInOrder(['intro-player', 'activity-grid', 'Still photo']);

        ProductionStep::create(['title' => 'Last clip', 'video_url' => 'https://vimeo.com/123456', 'visible' => true, 'sort_order' => 2]);
        $clip = ProductionStep::create(['title' => 'First clip', 'video' => 'clip.mp4', 'path' => 'poster.jpg', 'visible' => true, 'sort_order' => 1]);
        $this->get('/')->assertOk()->assertSeeInOrder(['intro-player', 'youtube-nocookie.com/embed/abcdefghijk',
            'First clip', '/media/activity-video/'.$clip->id, '/media/step/'.$clip->id, 'Last clip',
            'intro-navigation', 'data-video-picker', 'activity-grid', 'Still photo'])
            ->assertDontSee('Duplicate')->assertDontSee('Hidden film')->assertDontSee('data-media="video"', false);

        $site->update(['video_url' => null]);
        $this->get('/')->assertOk()->assertDontSee('intro-player');
    }

    public function test_uploaded_activity_video_and_cover_follow_visibility_and_replacement(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post('/admin/production/save', [
            'title' => 'Workshop tour',
            'path' => UploadedFile::fake()->createWithContent('cover.jpg', file_get_contents(resource_path('photos/mayo.jpg'))),
            'video' => UploadedFile::fake()->create('tour.mp4', 100, 'video/mp4'),
        ])->assertSessionHasNoErrors();
        $entry = ProductionStep::firstOrFail();
        $video = route('media', ['activity-video', $entry]);
        $cover = route('media', ['step', $entry]);
        $save = route('admin.save', ['production', $entry]);
        $fields = ['title' => $entry->title, 'visible' => 1];
        $this->get(route('admin.edit', ['production', $entry]))->assertSee($video)->assertSee($cover);
        $this->get($video)->assertOk();
        $this->post('/admin/logout');
        $this->get('/production')->assertDontSee($entry->title);
        $this->get($video)->assertNotFound();
        $this->get($cover)->assertNotFound();

        $this->actingAs($admin)->post($save, $fields)->assertSessionHasNoErrors();
        $this->post('/admin/logout');
        $this->get('/production')->assertSee($cover)->assertSee($video)->assertSee('data-media="video"', false);
        $this->get($video)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get($cover)->assertOk();

        $this->actingAs($admin)->post($save, $fields + ['video_url' => 'https://vimeo.com/123456'])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($entry->video);
        Storage::disk('local')->assertExists($entry->path);
        $this->get($video)->assertNotFound();
        $this->get('/production')->assertSee('player.vimeo.com/video/123456')->assertSee($cover);
        $this->post($save, $fields + ['video' => UploadedFile::fake()->create('tour.webm', 50, 'video/webm')])
            ->assertSessionHasNoErrors();
        $this->assertNull($entry->refresh()->video_url);
        $this->post($save, $fields + ['remove_video' => '1'])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($entry->video);
        $this->get('/production')->assertSee('data-media="photo"', false)->assertDontSee($video);
    }

    public function test_invalid_or_conflicting_activity_videos_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $url = '/admin/production/save';
        $this->post($url, ['title' => 'Test', 'video_url' => 'https://invalid.test/video'])->assertSessionHasErrors('video_url');
        $this->post($url, ['title' => 'Test', 'video' => UploadedFile::fake()->create('clip.txt', 1, 'text/plain')])
            ->assertSessionHasErrors('video');
        $this->post($url, ['title' => 'Test', 'video_url' => 'https://vimeo.com/123456',
            'video' => UploadedFile::fake()->create('clip.mp4', 50, 'video/mp4')])->assertSessionHasErrors('video_url');
        $this->assertDatabaseCount('production_steps', 0);
    }
}
