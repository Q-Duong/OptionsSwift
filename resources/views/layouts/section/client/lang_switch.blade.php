{{-- Nút chuyển ngôn ngữ EN / VI (giữ nguyên trang hiện tại; middleware SetLocale xử lý ?lang=) --}}
<div class="os-lang" role="group" aria-label="{{ __('Language') }}">
    <a href="{{ locale_switch_url('en') }}" class="{{ is_vi() ? '' : 'active' }}" hreflang="en" lang="en" @if (!is_vi()) aria-current="true" @endif>EN</a>
    <a href="{{ locale_switch_url('vi') }}" class="{{ is_vi() ? 'active' : '' }}" hreflang="vi" lang="vi" @if (is_vi()) aria-current="true" @endif>VI</a>
</div>
