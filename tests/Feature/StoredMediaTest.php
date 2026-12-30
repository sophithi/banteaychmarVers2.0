<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\ProductionStep;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoredMediaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_certificate_editor_identifies_the_saved_pdf_without_exposing_its_storage_path(): void
    {
        $certificate = Certificate::create([
            'title' => 'Food production', 'issuer' => 'Workshop registry', 'issued' => '2025-03-11',
            'path' => 'showcase/private-name.PDF', 'visible' => false,
        ]);
        Storage::disk('local')->put($certificate->path, str_pad('%PDF-1.4', 1536));
        $this->get('/admin/certificates')->assertOk()->assertSee('PDF')->assertSee('Workshop registry')->assertSee('2025-03-11');
        $this->get(route('admin.edit', ['certificates', $certificate]))->assertOk()
            ->assertSee(route('media', ['certificate', $certificate]))->assertSee('data-preview-pdf', false)
            ->assertSee('Food production')->assertSee('1.5 KB')->assertSee('បើក PDF')
            ->assertDontSee($certificate->path)->assertDontSee('remove_path')->assertDontSee('មើលឯកសារបច្ចុប្បន្ន');
    }

    public function test_images_and_videos_are_identifiable_and_have_independent_replacement_controls(): void
    {
        $site = SiteSetting::create(['logo' => 'brand.png', 'about_photo' => 'workshop.jpg', 'video' => 'intro.mp4']);
        $activity = ProductionStep::create(['title' => 'Tour', 'path' => 'poster.webp', 'video' => 'tour.webm']);
        foreach (['brand.png', 'workshop.jpg', 'intro.mp4', 'poster.webp', 'tour.webm'] as $file) {
            Storage::disk('local')->put($file, 'fixture');
        }
        foreach (['settings' => 'logo', 'about' => 'about_photo', 'video' => 'video'] as $section => $field) {
            $this->get('/admin/'.$section.'/edit')->assertOk()
                ->assertSee('src="'.route('media', [$field, $site]).'"', false)
                ->assertSee('name="remove_'.$field.'"', false)->assertSee('data-replace', false)
                ->assertSee('data-clear-file', false)->assertSee('បានរក្សាទុក');
        }
        $this->get(route('admin.edit', ['production', $activity]))->assertOk()
            ->assertSee('រូបគម្របវីដេអូ')->assertSee('WEBP')->assertSee('WEBM')
            ->assertSee('name="remove_path"', false)->assertSee('name="remove_video"', false)
            ->assertSee('data-upload-url=', false)->assertSee('វីដេអូសកម្មភាព');
    }

    public function test_missing_file_has_a_replacement_prompt_instead_of_a_broken_preview(): void
    {
        $site = SiteSetting::create(['about_photo' => 'missing.jpg']);
        $this->get('/admin/about/edit')->assertOk()->assertSee('រកមិនឃើញឯកសារ')
            ->assertSee('ជ្រើសឯកសារជំនួស')->assertDontSee(route('media', ['about_photo', $site]));
        $this->get('/admin/production/edit')->assertOk()->assertDontSee('class="stored-file"', false)
            ->assertDontSee('data-replace')->assertSee('data-upload-url=', false);
    }
}
