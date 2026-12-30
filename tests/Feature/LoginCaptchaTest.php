<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\LoginCaptcha;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginCaptchaTest extends TestCase
{
    private function challenge(): array
    {
        $response = $this->get('/admin/login')->assertOk()->assertSee('name="captcha"', false);
        $challenge = $response->viewData('captcha');
        $this->assertStringStartsWith('data:image/png;base64,', $challenge['image']);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        return [
            'captcha_id' => $challenge['id'],
            'captcha' => session(LoginCaptcha::SESSION_KEY.'.'.$challenge['id'].'.code'),
        ];
    }

    public function test_admin_password_replaces_a_raw_sql_value_and_allows_normal_login(): void
    {
        $owner = User::factory()->create(['is_admin' => true]);
        $admin = User::factory()->create(['is_admin' => true]);
        DB::table('users')->where('id', $admin->id)->update(['password' => 'unhashed test value']);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'unhashed test value'] + $this->challenge())
            ->assertRedirect('/admin/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        $password = bin2hex(random_bytes(16));

        $this->artisan('admin:password', ['email' => $admin->email])
            ->expectsQuestion('Choose a new password (at least 12 characters, maximum 72 bytes)', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $this->assertTrue(Hash::check($password, $admin->fresh()->password));
        $this->assertSame($owner->password, $owner->fresh()->password);
        $this->assertDatabaseCount('users', 2);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => $password] + $this->challenge())
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_hash_only_prints_a_hash_for_a_confirmed_password(): void
    {
        $password = bin2hex(random_bytes(16));
        $prompt = 'Choose a new password (at least 12 characters, maximum 72 bytes)';
        $this->artisan('admin:hash')
            ->expectsQuestion($prompt, $password)->expectsQuestion('Confirm password', 'different')
            ->doesntExpectOutputToContain('$2y$')->assertFailed();

        $this->artisan('admin:hash')
            ->expectsQuestion($prompt, $password)->expectsQuestion('Confirm password', $password)
            ->expectsOutputToContain('$2y$')->doesntExpectOutputToContain($password)->assertSuccessful();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_admin_commands_protect_existing_accounts_and_require_confirmed_passwords(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $this->artisan('admin:password', ['email' => $user->email])->assertFailed();
        $this->artisan('admin:password', ['email' => 'missing@example.com'])->assertFailed();
        $this->assertSame($user->password, $user->fresh()->password);

        $prompt = 'Choose a new password (at least 12 characters, maximum 72 bytes)';
        $password = bin2hex(random_bytes(16));
        $args = ['email' => 'second@example.com'];
        $this->artisan('admin:create', $args)
            ->expectsQuestion($prompt, $password)->expectsQuestion('Confirm password', $password)->assertSuccessful();
        $admin = User::where($args)->firstOrFail();
        $this->assertTrue(Hash::check($password, $admin->password));
        $this->assertTrue($admin->can('admin'));

        $this->artisan('admin:create', $args)->assertFailed();
        $this->artisan('admin:password', $args)->expectsQuestion($prompt, 'short')->assertFailed();
        $this->artisan('admin:password', $args)->expectsQuestion($prompt, str_repeat('a', 73))->assertFailed();
        $this->artisan('admin:password', $args)
            ->expectsQuestion($prompt, $password)->expectsQuestion('Confirm password', 'different')->assertFailed();
        $this->assertSame($admin->password, $admin->fresh()->password);
    }

    public function test_missing_wrong_expired_and_replayed_answers_cannot_log_in(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $credentials = ['email' => $admin->email, 'password' => 'password'];
        $this->post('/admin/login', $credentials)->assertSessionHasErrors('captcha');
        $challenge = $this->challenge();
        $wrong = $challenge['captcha'] === '11111' ? '22222' : '11111';
        $this->post('/admin/login', ['captcha' => $wrong] + $credentials + $challenge)
            ->assertRedirect('/admin/login')->assertSessionHasErrors('captcha')
            ->assertSessionHasInput('email', $admin->email)->assertSessionMissing('_old_input.password');
        $this->post('/admin/login', $credentials + $challenge)->assertSessionHasErrors('captcha');
        $fresh = $this->challenge();
        $this->travel(5)->minutes();
        $this->post('/admin/login', $credentials + $fresh)->assertSessionHasErrors('captcha');
        $this->assertGuest();
    }

    public function test_refresh_replaces_only_the_current_tabs_code_and_allows_khmer_digits(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $credentials = ['email' => $admin->email, 'password' => 'password'];
        $tab = $this->challenge();
        $other = $this->challenge();
        $response = $this->postJson('/admin/login/captcha', ['captcha_id' => $tab['captcha_id']])
            ->assertOk()->assertJsonStructure(['id', 'image'])->assertJsonMissingPath('code');
        $id = $response->json('id');
        $this->assertNotSame($tab['captcha_id'], $id);
        $this->assertSame($other['captcha'], session(LoginCaptcha::SESSION_KEY.'.'.$other['captcha_id'].'.code'));
        $this->post('/admin/login', $credentials + $tab)->assertSessionHasErrors('captcha');

        $code = session(LoginCaptcha::SESSION_KEY.'.'.$id.'.code');
        $khmer = strtr($code, ['០', '១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩']);
        $this->post('/admin/login', $credentials + ['captcha_id' => $id, 'captcha' => $khmer])
            ->assertRedirect('/admin')->assertSessionMissing(LoginCaptcha::SESSION_KEY);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_correct_answer_does_not_replace_password_or_admin_checks(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $challenge = $this->challenge();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'] + $challenge)
            ->assertSessionHasErrors('email');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong'] + $this->challenge())
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
