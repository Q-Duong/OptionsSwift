@extends('layouts.default')
@section('title', 'Privacy Policy')
@section('description', 'How PhoHoaViet collects, uses and protects your personal data, including account, billing and usage information.')

@section('content')
    @include('layouts.section.client.header')

    <section class="os-page-hero">
        <div class="os-container">
            <span class="os-eyebrow">Legal</span>
            <h1>Privacy Policy</h1>
            <p class="mono" style="font-size:14px;">Last updated: November 21, 2026</p>
        </div>
    </section>

    <div class="os-container">
        <div class="os-card os-prose">
            <section>
                <h2>Overview</h2>
                <p>This Privacy Policy explains what personal data PhoHoaViet ("we", "us") collects when you use our website and trading terminal, why we collect it, and the choices you have. By creating an account or using our services, you agree to this policy.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Information we collect</h2>
                <ul>
                    <li><strong>Account information:</strong> your name, email address and an encrypted (hashed) password. We never store your password in readable form.</li>
                    <li><strong>Billing information:</strong> payments are processed by <strong>Stripe</strong>. Your full card number is sent directly to Stripe and is never stored on our servers. We only keep a reference to your Stripe customer, your plan, billing status, invoice amounts and the card brand and last four digits.</li>
                    <li><strong>Usage and technical data:</strong> IP address, browser type and session cookies needed to keep you logged in, protect your account and prevent abuse (for example, limiting repeated login attempts).</li>
                    <li><strong>Communications:</strong> emails you send to our support team.</li>
                </ul>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>How we use your information</h2>
                <ul>
                    <li>To create and secure your account, verify your email and let you reset your password.</li>
                    <li>To provide the trading terminal and check that your subscription or trial is active.</li>
                    <li>To process payments, trials, upgrades, downgrades, cancellations and to send billing-related emails.</li>
                    <li>To respond to support requests and send important service notices (such as price or policy changes).</li>
                    <li>To detect, prevent and investigate fraud, abuse and security incidents.</li>
                </ul>
                <p>We do not sell your personal data, and we do not use it for third-party advertising.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Who we share it with</h2>
                <p>We share only what is necessary with service providers that help us run PhoHoaViet:</p>
                <ul>
                    <li><strong>Stripe</strong> — payment processing and subscription billing.</li>
                    <li><strong>Our hosting provider</strong> — to store the website and database securely.</li>
                    <li><strong>Our email provider</strong> — to deliver verification, password reset and billing emails.</li>
                    <li><strong>Our market data terminal</strong> — receives only an anonymous account ID and a short-lived access token so you can open the terminal. Your name and email are not shared with it.</li>
                    <li><strong>Google Fonts</strong> — to load the fonts used on the website.</li>
                </ul>
                <p>We may also disclose information when required by law or to protect our rights, users or the public.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Cookies</h2>
                <p>We use essential cookies only: a session cookie to keep you logged in and a security token that protects forms. We do not use advertising cookies.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Data retention &amp; security</h2>
                <p>We keep your account data while your account is active. Billing records are kept for as long as required for accounting and tax purposes. Passwords are hashed, connections are encrypted with HTTPS, and access to our systems is restricted.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Your rights</h2>
                <p>You can view and update your name and password at any time from <strong>Account &amp; billing</strong>, and manage your card and invoices through the Stripe billing portal. You may also ask us to access, correct, export or delete your personal data by contacting us at <a class="os-link" href="mailto:optionsswift85@gmail.com">optionsswift85@gmail.com</a>.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Changes to this policy</h2>
                <p>We may update this policy from time to time. When we make significant changes, we will update the date above and, where appropriate, notify you by email.</p>
            </section>
        </div>
    </div>

    @include('layouts.section.client.footer')
@endsection
