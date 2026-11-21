<footer class="os-footer">
    <div class="os-container">
        <div class="os-footer-grid">
            <div class="os-footer-brand">
                <a href="{{ lroute('home.index') }}" class="os-brand">
                    <img src="{{ versionResource('assets/images/logo/phohoaviet-logo.png') }}" alt="PhoHoaViet logo" width="40" height="40">
                    <span class="os-brand-name">PhoHoa<span>Viet</span></span>
                </a>
                <p>{{ __('Professional real-time institutional money flow intelligence for options traders.') }}</p>
                <div style="margin-top:16px;">@include('layouts.section.client.lang_switch')</div>
            </div>

            <div>
                <h4>{{ __('Platform') }}</h4>
                <ul>
                    <li><a href="{{ lroute('home.index') }}#features">{{ __('Features') }}</a></li>
                    <li><a href="{{ lroute('home.index') }}#pricing">{{ __('Pricing') }}</a></li>
                    <li><a href="{{ lroute('about') }}" class="{{ request()->routeIs('about', 'vi.about') ? 'active' : '' }}">{{ __('About') }}</a></li>
                    <li><a href="{{ lroute('contact') }}" class="{{ request()->routeIs('contact', 'vi.contact') ? 'active' : '' }}">{{ __('Contact support') }}</a></li>
                </ul>
            </div>

            <div>
                <h4>{{ __('Legal') }}</h4>
                <ul>
                    <li><a href="{{ lroute('terms') }}" class="{{ request()->routeIs('terms', 'vi.terms') ? 'active' : '' }}">{{ __('Terms & Conditions') }}</a></li>
                    <li><a href="{{ lroute('privacy') }}" class="{{ request()->routeIs('privacy', 'vi.privacy') ? 'active' : '' }}">{{ __('Privacy Policy') }}</a></li>
                    <li><a href="{{ lroute('refund') }}" class="{{ request()->routeIs('refund', 'vi.refund') ? 'active' : '' }}">{{ __('Refund & Cancellation') }}</a></li>
                </ul>
            </div>
        </div>

        <div class="os-footer-risk">
            <strong>{{ __('Risk disclaimer:') }}</strong> {{ __('Trading stocks and options involves substantial risk of loss and is not suitable for every investor. PhoHoaViet provides market data and analysis for informational and educational purposes only and is not a registered investment advisor or broker-dealer.') }}
        </div>

        <div class="os-footer-bottom">
            <span>&copy; {{ date('Y') }} PhoHoaViet. {{ __('All rights reserved.') }}</span>
            <span class="mono">{{ __('Built for options traders') }}</span>
        </div>
    </div>
</footer>
