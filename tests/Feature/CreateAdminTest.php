<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    public function test_only_admins_can_create_an_admin(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)->post('/admin/users')->assertForbidden();
        $user->is_admin = true;
        $user->save();
        $this->actingAs($user)->get('/admin/users/create')->assertOk()->assertSee('បង្កើតអ្នកគ្រប់គ្រង');
        $data = [
            'name' => 'Test',
            'email' => 'new@example.com',
            'password' => 'test-password-123',
            'password_confirmation' => 'test-password-123',
        ];
        $this->post('/admin/users', $data)->assertSessionHas('success');
        $admin = User::whereEmail($data['email'])->firstOrFail();
        $this->assertTrue((bool) $admin->is_admin);
        $this->assertTrue(Hash::check($data['password'], $admin->password));
        $this->post('/admin/users', $data)->assertSessionHasErrors('email');
    }
}
