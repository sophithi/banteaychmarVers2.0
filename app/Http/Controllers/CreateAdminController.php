<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CreateAdminController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => ['required', 'string', 'min:12', 'confirmed', function ($attribute, $value, $fail) {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('ពាក្យសម្ងាត់មិនអាចលើសពី 72 បៃទេ។');
                }
            }],
        ], [
            'password.confirmed' => 'ពាក្យសម្ងាត់មិនត្រូវគ្នា។',
            'email.unique' => 'អ៊ីមែលនេះត្រូវបានប្រើរួចហើយ។',
        ]);

        $data['password'] = Hash::make($data['password']);
        $user = new User($data);
        $user->is_admin = true;
        $user->save();

        return to_route('admin.users.create')->with('success', 'បានបង្កើតអ្នកគ្រប់គ្រង '.$user->email);
    }
}
