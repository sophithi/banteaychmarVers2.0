<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AboutEditorTest extends TestCase
{
    public function test_replacing_and_removing_the_cover_preserves_gallery_photos(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $gallery = ['workshop' => 'workshop.jpg'];
        $site = SiteSetting::create(['about_photo' => 'old.jpg', 'about_gallery' => $gallery]);
        $disk->put('old.jpg', 'old');
        $disk->put('workshop.jpg', 'gallery');

        $this->get('/admin/about/edit')->assertOk()
            ->assertSee('type="file" name="about_photo"', false)
            ->assertSee('name="discard[]" value="workshop"', false);
        $this->post('/admin/about/save', [
            'about_photo' => UploadedFile::fake()->createWithContent('cover.png', file_get_contents(resource_path('photos/mayo-carton.png'))),
        ])->assertSessionHasNoErrors();
        $cover = $site->refresh()->about_photo;
        $disk->assertExists($cover);
        $disk->assertMissing('old.jpg');

        $this->post('/admin/about/save', ['remove_about_photo' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($site->refresh()->about_photo);
        $disk->assertMissing($cover);
        $this->assertSame($gallery, $site->about_gallery);
        $disk->assertExists('workshop.jpg');
    }

    public function test_about_editor(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/about/edit')->assertOk()->assertSee('about-editor');
        $file = fn () => UploadedFile::fake()->createWithContent('photo.png', file_get_contents(resource_path('photos/mayo-carton.png')));
        $this->post('/admin/about/save', [
            'about_title' => 'Our story',
            'about' => '<script>bad</script>',
            'format' => json_encode([
                ['insert' => '<script>bad</script>', 'attributes' => ['bold' => true]],
                ['insert' => "\n", 'attributes' => ['list' => 'bullet', 'align' => 'center']],
            ]),
            'photos' => [$file(), $file()],
        ])->assertSessionHasNoErrors()->assertStatus(303);
        $site = SiteSetting::current();
        $this->assertCount(2, $site->about_gallery);
        $key = array_key_first($site->about_gallery);
        $this->get('/about')->assertOk()->assertSee('Our story')
            ->assertSee('<ul><li class="align-center"><strong>&lt;script&gt;', false);
        $this->get(route('media', ['about-'.$key, $site]))->assertOk();
        $this->post('/admin/about/save', ['discard' => [$key]])->assertStatus(303);
        $disk->assertMissing($site->about_gallery[$key]);
        $this->assertCount(1, $site->refresh()->about_gallery);
    }
}
