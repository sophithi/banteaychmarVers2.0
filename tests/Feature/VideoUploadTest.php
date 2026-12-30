<?php

namespace Tests\Feature;

use App\Models\ProductionStep;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\VideoUpload;
use Illuminate\Foundation\Vite;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class VideoUploadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function chunk(string $contents, int $total, int $offset = 0, ?string $upload = null): TestResponse
    {
        $query = http_build_query(compact('total', 'offset', 'upload'));

        return $this->call('POST', '/admin/video-chunks?'.$query, [], [], [], [
            'CONTENT_TYPE' => 'application/octet-stream', 'HTTP_ACCEPT' => 'application/json',
        ], $contents);
    }

    private function mp4(): string
    {
        // Minimal ISO base media header for real MIME detection after assembly.
        return pack('N', 24).'ftypisom'.pack('N', 512).'isomiso2'.str_repeat("\0", 400);
    }

    public function test_an_oversized_direct_post_links_back_to_the_editor(): void
    {
        if ((int) ini_get('post_max_size') === 0) {
            $this->markTestSkipped('This PHP installation has no POST size limit.');
        }

        $this->withServerVariables(['CONTENT_LENGTH' => PHP_INT_MAX])
            ->post('/admin/production/save/7')
            ->assertStatus(413)->assertSee('ឯកសារធំពេក')->assertSee('100 MB')
            ->assertSee('5 MB')->assertSee('/admin/production/edit/7')->assertDontSee('PostTooLargeException');
        $this->post('/admin/video/save')->assertStatus(413)->assertSee('/admin/video/edit')->assertDontSee('5 MB');
        $this->post('/admin/products/save/23')->assertStatus(413)->assertSee('/admin/products/edit/23')
            ->assertSee('5 MB')->assertDontSee('100 MB');
        $this->post('/admin/production/save-extra')->assertStatus(413)->assertDontSee('/admin/production/edit');
        $this->post('/admin/video/save/7')->assertStatus(413)->assertDontSee('/admin/video/edit');
        $this->post('/other')->assertStatus(413)->assertSee('href="'.route('home').'"', false);
    }

    public function test_oversized_upload_page_still_renders_before_the_frontend_is_built(): void
    {
        $this->withVite();
        $this->app->make(Vite::class)->useBuildDirectory('missing-test-build')->useHotFile(public_path('missing-test-hot'));
        $this->view('errors.413')->assertSee('ឯកសារធំពេក')->assertDontSee('manifest.json');
    }

    public function test_completed_upload_can_be_saved_once_with_its_cover(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/production/edit')->assertOk()->assertSee('data-upload-url=', false)
            ->assertSee('100 MB')->assertSee('data-upload-progress');
        $video = $this->mp4();
        $size = strlen($video);
        $id = $this->chunk(substr($video, 0, 11), $size)->assertNoContent()->assertHeader('Upload-Offset', '11')
            ->headers->get('Upload-Id');
        $this->chunk(substr($video, 11), $size, 11, $id)->assertNoContent()
            ->assertHeader('Upload-Id', $id)->assertHeader('Upload-Offset', (string) $size);
        $fields = ['title' => 'Tour', 'video_upload' => $id];
        $this->post('/admin/production/save', $fields + [
            'path' => UploadedFile::fake()->createWithContent('cover.jpg', file_get_contents(resource_path('photos/mayo.jpg'))),
        ])->assertStatus(303)->assertSessionHasNoErrors();

        $activity = ProductionStep::sole();
        $disk = Storage::disk('local');
        $disk->assertExists($activity->path);
        $this->assertSame($video, $disk->get($activity->video));
        $this->assertStringEndsWith('.mp4', $activity->video);
        $this->assertEmpty($disk->files('video-uploads'));
        $this->post('/admin/production/save', $fields)->assertSessionHasErrors('video');
        $this->assertDatabaseCount('production_steps', 1);
    }

    public function test_incomplete_or_invalid_upload_does_not_replace_an_existing_video(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $disk = Storage::disk('local');
        $disk->put('showcase/original.mp4', 'original');
        $activity = ProductionStep::create(['title' => 'Tour', 'video' => 'showcase/original.mp4']);
        $save = '/admin/production/save/'.$activity->id;
        $id = $this->chunk('bad', 6)->assertNoContent()->headers->get('Upload-Id');
        $fields = ['video_upload' => $id, 'title' => 'Update'];
        $this->post($save, $fields)->assertSessionHasErrors('video');
        $this->chunk('x', 6, 1, $id)->assertJsonValidationErrors('video');
        $this->chunk('x', 7, 3, $id)->assertJsonValidationErrors('video');
        $this->chunk('data', 6, 3, $id)->assertJsonValidationErrors('video');
        $this->chunk('txt', 6, 3, $id)->assertNoContent();
        $this->post($save, $fields)->assertSessionHasErrors('video')
            ->assertRedirect('/admin/production/edit/'.$activity->id);
        $this->assertEmpty($disk->files('video-uploads'));
        $this->assertSame('Tour', $activity->refresh()->title);
        $this->assertSame('original', $disk->get($activity->video));
    }

    public function test_only_the_uploading_admin_can_finish_a_video_and_limits_are_enforced(): void
    {
        $this->chunk('a', 1)->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->chunk('a', 1)->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $this->chunk('a', VideoUpload::MAX_MB * 1024 * 1024 + 1)->assertJsonValidationErrors('total');
        $this->chunk('', 1)->assertJsonValidationErrors('video');
        $this->chunk(str_repeat('a', VideoUpload::CHUNK_BYTES + 1), VideoUpload::CHUNK_BYTES + 1)
            ->assertJsonValidationErrors('video');
        $this->chunk('a', 2)->assertNoContent();
        $this->travel(25)->hours();
        $video = $this->mp4();
        $id = $this->chunk($video, strlen($video))->assertNoContent()->headers->get('Upload-Id');
        $this->assertCount(1, Storage::disk('local')->files('video-uploads'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/video/save', ['video_upload' => $id])->assertSessionHasErrors('video');
        $this->actingAs($admin);
        $this->post('/admin/video/save', ['video_upload' => $id])->assertSessionHasNoErrors();
        $this->assertSame($video, Storage::disk('local')->get(SiteSetting::current()->video));
    }
}
