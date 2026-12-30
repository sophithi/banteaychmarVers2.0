<?php

namespace App\Http\Controllers;

use App\Support\LoginCaptcha;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class LoginController extends Controller
{
    public function form(Request $request, LoginCaptcha $captcha)
    {
        if ($request->user()?->can('admin')) {
            return to_route('admin.dashboard');
        }

        return response()->view('admin.pages.login', ['captcha' => $captcha->issue($request->session())])
            ->header('Cache-Control', 'private, no-store');
    }

    public function refreshCaptcha(Request $request, LoginCaptcha $captcha)
    {
        $request->validate(['captcha_id' => 'required|string|alpha_num:ascii|size:32']);

        return response()->json($captcha->issue($request->session(), $request->input('captcha_id')))
            ->header('Cache-Control', 'private, no-store');
    }

    public function login(Request $request, LoginCaptcha $captcha)
    {
        $valid = $captcha->consume($request->session(), $request->input('captcha_id'), $request->input('captcha'));
        if (! $valid) {
            return to_route('login')->withErrors(['captcha' => 'លេខ CAPTCHA មិនត្រឹមត្រូវ ឬផុតកំណត់។ សូមបញ្ចូលលេខក្នុងរូបថ្មី។'])->onlyInput('email');
        }

        $credentials = Validator::make($request->only('email', 'password'), ['email' => 'required|email', 'password' => 'required|string']);
        if ($credentials->fails()) {
            return to_route('login')->withErrors($credentials)->onlyInput('email');
        }
        if (! Auth::attempt($credentials->validated() + ['is_admin' => true])) {
            return to_route('login')->withErrors(['email' => 'មិនអាចចូលបានទេ។ សូមពិនិត្យអ៊ីមែល និងពាក្យសម្ងាត់ម្ដងទៀត។'])->onlyInput('email');
        }
        $request->session()->forget(LoginCaptcha::SESSION_KEY);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
