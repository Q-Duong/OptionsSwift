@extends('layouts.default')
@section('title', 'Contact Us')
@section('description', 'Contact the PhoHoaViet support team by email for help with your account, subscription or the trading terminal.')

@section('content')
    @include('layouts.section.client.header')

    <section class="os-page-hero">
        <div class="os-container">
            <span class="os-eyebrow">Support</span>
            <h1>We're here to help</h1>
            <p>Questions about your account, billing or the terminal? Reach out and our team will get back to you.</p>
        </div>
    </section>

    <div class="os-container">
        <div class="os-contact-grid">
            <div class="os-card">
                <div class="os-feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
                <h3>Email support</h3>
                <p>The best way to reach us. Include your account email so we can help faster.</p>
                <div class="value">optionsswift85@gmail.com</div>
                <a href="mailto:optionsswift85@gmail.com" class="os-btn os-btn-primary os-btn-sm" style="margin-top:18px;">Send an email</a>
            </div>

            <div class="os-card">
                <div class="os-feature-icon info"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></div>
                <h3>Business hours</h3>
                <p>We reply to messages during US market days.</p>
                <div class="value">Mon – Fri · 9:00 AM – 5:00 PM (EST)</div>
            </div>
        </div>

        <div class="os-card os-prose" style="max-width:820px; margin:18px auto 0;">
            <h2>Billing questions</h2>
            <p>You can update your card, download invoices, change or cancel your plan any time from <strong>Manage plan</strong> and <strong>Account &amp; billing</strong> after logging in.</p>
        </div>
    </div>

    @include('layouts.section.client.footer')
@endsection
