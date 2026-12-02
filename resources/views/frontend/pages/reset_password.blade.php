@extends('frontend.master')

@section('main_content')
@php
    $eyeBtn = '<button type="button" class="nahau-eye" data-nahau-eye aria-label="'.e(__('Show password')).'" data-show="'.e(__('Show password')).'" data-hide="'.e(__('Hide password')).'" aria-pressed="false">'
        .'<svg class="eye-on" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>'
        .'<svg class="eye-off" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.9 5.7A9.7 9.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.2 4M6.1 7.4A15.6 15.6 0 0 0 2.5 12S6 18.5 12 18.5a9.6 9.6 0 0 0 4-.9"/><path d="M9.9 9.9a3.2 3.2 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg>'
        .'</button>';
@endphp
<section class="maan-signup-section maan-section">
    <div class="container" style="max-width:480px">
        <h3 class="mb-3">{{ __('Reset your password') }}</h3>
        <form class="nahau-reset-form" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="maan-input-group">
                <label for="rpEmail">{{ __('Email') }}</label>
                <input id="rpEmail" type="email" name="email" class="form-control" value="{{ old('email', $email) }}" required>
                @error('email')<span class="text-danger">{{ $message }}</span>@enderror
            </div>
            <div class="maan-input-group">
                <label for="rpPass">{{ __('New password') }}</label>
                <div class="nahau-pass">
                    <input id="rpPass" type="password" name="password" class="form-control" minlength="6" required autocomplete="new-password">
                    {!! $eyeBtn !!}
                </div>
                @error('password')<span class="text-danger">{{ $message }}</span>@enderror
            </div>
            <div class="maan-input-group">
                <label for="rpPass2">{{ __('Confirm password') }}</label>
                <div class="nahau-pass">
                    <input id="rpPass2" type="password" name="password_confirmation" class="form-control" minlength="6" required autocomplete="new-password">
                    {!! $eyeBtn !!}
                </div>
            </div>
            <div class="maan-input-group">
                <button class="maan-btn" type="submit">{{ __('Update password') }}</button>
            </div>
        </form>
    </div>
</section>
@endsection
