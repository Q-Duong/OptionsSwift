@extends('layouts.default')
@section('title', __('Access denied'))
@section('robots', 'noindex, nofollow')

@section('content')
    @include('layouts.section.client.header')

    <div class="os-center-page">
        <div class="os-card os-verify">
            <div class="os-verify-icon" style="background:var(--bear-soft); color:var(--bear); border-color:rgba(255,77,109,.3);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
            <h1>{{ __('Access denied') }}</h1>
            <p>{{ __("You don't have permission to view this page.") }}</p>
            <a href="{{ lroute('home.index') }}" class="os-btn os-btn-primary" style="margin-top:22px;">{{ __('Back to home') }}</a>
        </div>
    </div>
@endsection
