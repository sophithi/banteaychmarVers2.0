@extends('admin.layouts.app')
@section('title', 'បង្កើតអ្នកគ្រប់គ្រង')
@section('content')
<form class="panel login" method="post" action="{{ route('admin.users.store') }}">
    @csrf
    <h1>បង្កើតអ្នកគ្រប់គ្រង</h1>
    <label>ឈ្មោះ<input name="name" value="{{ old('name') }}" maxlength="255" required></label>
    <label>អ៊ីមែល<input type="email" name="email" value="{{ old('email') }}" maxlength="255" required></label>
    <label>ពាក្យសម្ងាត់ (យ៉ាងតិច 12 តួ)<input type="password" name="password" autocomplete="new-password" minlength="12" required></label>
    <label>បញ្ជាក់ពាក្យសម្ងាត់<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
    <button class="button">បង្កើត</button>
</form>
@endsection
