@extends('layouts.default')
@section('title', 'Refund & Cancellation Policy')
@section('description', 'PhoHoaViet free trial, cancellation, plan change and refund policy for monthly, 6-month and annual subscriptions.')

@php
    $trialDays = \App\Support\Plans::trialDays();
    $monthly = \App\Support\Plans::all()[0];
@endphp

@section('content')
    @include('layouts.section.client.header')

    <section class="os-page-hero">
        <div class="os-container">
            <span class="os-eyebrow">Legal</span>
            <h1>Refund &amp; Cancellation Policy</h1>
            <p class="mono" style="font-size:14px;">Last updated: November 21, 2026</p>
        </div>
    </section>

    <div class="os-container">
        <div class="os-card os-prose">
            <section>
                <h2>Free trial</h2>
                <ul>
                    <li>New accounts can try PhoHoaViet free for <strong>{{ $trialDays }} days</strong>. A card is required to start the trial.</li>
                    <li>If you do not cancel before the trial ends, your subscription starts automatically and your card is charged for the {{ $monthly['name'] }} plan ({{ $monthly['price'] }}/{{ $monthly['duration'] }}), or for the plan you switched to during the trial.</li>
                    <li>Cancel any time before the trial ends and <strong>you will not be charged</strong>.</li>
                    <li>The free trial is available once per customer.</li>
                </ul>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Cancelling your subscription</h2>
                <ul>
                    <li>You can cancel at any time from <strong>Manage plan</strong> after logging in.</li>
                    <li>Cancellation stops future renewals. You keep full access until the end of the billing period you already paid for.</li>
                    <li>You can resume your subscription any time before that period ends.</li>
                </ul>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Changing plans</h2>
                <ul>
                    <li><strong>Upgrades</strong> (to a longer plan) take effect immediately. You are charged the new plan price minus a credit for the unused time on your current plan. The exact amount is shown before you confirm.</li>
                    <li><strong>Downgrades</strong> (to a shorter plan) take effect at your next renewal date. There is no charge or refund at the time of the change.</li>
                </ul>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Refunds</h2>
                <ul>
                    <li>Subscription payments are <strong>non-refundable</strong>, including partially used billing periods, except where required by applicable law.</li>
                    <li>If you were charged in error (for example, a duplicate charge or a charge after you cancelled), contact us within <strong>14 days</strong> of the charge and we will review and refund it.</li>
                    <li>Approved refunds are returned to the original payment method. Depending on your bank, it may take 5–10 business days to appear.</li>
                </ul>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Failed payments</h2>
                <p>If a renewal payment fails, we will notify you and retry the charge. Please update your card from <strong>Account &amp; billing</strong> to avoid losing access.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Contact</h2>
                <p>For billing questions or refund requests, email <a class="os-link" href="mailto:optionsswift85@gmail.com">optionsswift85@gmail.com</a> with the email address of your account.</p>
            </section>
        </div>
    </div>

    @include('layouts.section.client.footer')
@endsection
