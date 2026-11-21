<footer class="os-footer">
    <div class="os-container">
        <div class="os-footer-grid">
            <div class="os-footer-brand">
                <a href="{{ route('home.index') }}" class="os-brand">
                    <img src="{{ versionResource('assets/images/logo/phohoaviet-logo.png') }}" alt="PhoHoaViet logo" width="40" height="40">
                    <span class="os-brand-name">PhoHoa<span>Viet</span></span>
                </a>
                <p>Professional real-time institutional money flow intelligence for options traders.</p>
            </div>

            <div>
                <h4>Platform</h4>
                <ul>
                    <li><a href="{{ route('home.index') }}#features">Features</a></li>
                    <li><a href="{{ route('home.index') }}#pricing">Pricing</a></li>
                    <li><a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">About</a></li>
                    <li><a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">Contact support</a></li>
                </ul>
            </div>

            <div>
                <h4>Legal</h4>
                <ul>
                    <li><a href="{{ route('terms') }}" class="{{ request()->routeIs('terms') ? 'active' : '' }}">Terms &amp; Conditions</a></li>
                    <li><a href="{{ route('privacy') }}" class="{{ request()->routeIs('privacy') ? 'active' : '' }}">Privacy Policy</a></li>
                    <li><a href="{{ route('refund') }}" class="{{ request()->routeIs('refund') ? 'active' : '' }}">Refund &amp; Cancellation</a></li>
                </ul>
            </div>
        </div>

        <div class="os-footer-risk">
            <strong>Risk disclaimer:</strong> Trading stocks and options involves substantial risk of loss and is not suitable for every investor.
            PhoHoaViet provides market data and analysis for informational and educational purposes only and is not a registered investment advisor or broker-dealer.
        </div>

        <div class="os-footer-bottom">
            <span>&copy; {{ date('Y') }} PhoHoaViet. All rights reserved.</span>
            <span class="mono">Built for options traders</span>
        </div>
    </div>
</footer>
