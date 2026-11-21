{{--
    Danh sách điều kiện mật khẩu, tự tích xanh khi gõ (home.js).
    Khớp quy tắc server: Password::defaults() trong AppServiceProvider.
    Dùng: @include('layouts.section.client.password_rules', ['for' => 'password'])  — 'for' là id của ô mật khẩu.
--}}
<ul class="os-pw-rules" data-pw-rules="{{ $for ?? 'password' }}" aria-live="polite">
    <li data-rule="len">At least 8 characters</li>
    <li data-rule="upper">One uppercase letter (A–Z)</li>
    <li data-rule="lower">One lowercase letter (a–z)</li>
    <li data-rule="num">One number (0–9)</li>
    <li data-rule="sym">One special character (!@#$%…)</li>
</ul>
