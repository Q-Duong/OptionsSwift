{{-- Hộp giữ chân khách khi bấm huỷ gói (main.js: #btnTriggerCancel mở, #btnKeepPlan đóng, #btnConfirmCancel gửi form) --}}
<div id="retentionModal" class="glass-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="retentionTitle">
    <div class="glass-modal-content">
        <div class="os-modal-icon" style="background:var(--warn-soft); color:var(--warn); border:1px solid rgba(255,165,61,.35);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        </div>
        <h3 id="retentionTitle">{{ __('Cancel your subscription?') }}</h3>
        <p>{{ __('Your access stays active until the end of your current billing period. After that you will lose access to live flow, gamma levels and block alerts. You can resume any time before the period ends.') }}</p>

        <div class="os-modal-actions">
            <button type="button" id="btnConfirmCancel" class="os-btn os-btn-danger">
                <span class="auth-spinner" id="spinnerCancel"></span>
                <span class="btn-text">{{ __('Yes, cancel') }}</span>
            </button>
            <button type="button" id="btnKeepPlan" class="os-btn os-btn-primary">{{ __('Keep my plan') }}</button>
        </div>
    </div>
</div>
