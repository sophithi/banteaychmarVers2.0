@extends('admin.layouts.app')
@section('title','ចូលប្រើ')
@section('content')
<form class="panel login" method="post" action="{{ route('login.submit') }}">
    @csrf
    <h1>ចូលផ្ទាំងគ្រប់គ្រង</h1>
    <label>អ៊ីមែល<input type="email" name="email" autocomplete="username" value="{{ is_string(old('email')) ? old('email') : '' }}" required></label>
    <label>ពាក្យសម្ងាត់<input type="password" name="password" autocomplete="current-password" required></label>
    <div class="login-captcha">
        <label for="captcha">CAPTCHA <span>សូមបញ្ចូលលេខ5ខ្ទង់ក្នុងរូប</span></label>
        <div class="captcha-challenge">
            <img src="{{ $captcha['image'] }}" width="200" height="60" alt="រូបភាពលេខ CAPTCHA 5 ខ្ទង់">
            <a href="{{ route('login') }}" data-refresh-captcha="{{ route('login.captcha') }}">
                <x-admin-icon name="refresh" /> ប្ដូរលេខ
            </a>
        </div>
        <input type="hidden" name="captcha_id" value="{{ $captcha['id'] }}">
        <input id="captcha" name="captcha" autocomplete="off" inputmode="numeric" maxlength="5"
            pattern="[0-9០-៩]{5}" required aria-describedby="captcha-feedback">
        <span id="captcha-feedback" role="status"></span>
    </div>
    <button class="button">ចូលប្រើ →</button>
</form>
@endsection
