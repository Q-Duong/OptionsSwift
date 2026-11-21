@extends('layouts.default')
@section('title', __('Terms & Conditions'))
@section('description', __('Read the PhoHoaViet terms and conditions, risk acknowledgement and disclaimer. Market data and analysis are provided for informational purposes only.'))

@section('content')
    @include('layouts.section.client.header')

    <section class="os-page-hero">
        <div class="os-container">
            <span class="os-eyebrow">{{ __('Legal') }}</span>
            <h1>{{ __('Terms & Conditions') }}</h1>
            <p class="mono" style="font-size:14px;">{{ __('Last updated: :date', ['date' => fmt_date('2026-06-24')]) }}</p>
        </div>
    </section>

    @if (is_vi())
    <div class="os-container">
        <div class="os-card os-prose">
            <section>
                <h2>Miễn trừ trách nhiệm</h2>
                <p>PhoHoaViet cung cấp dữ liệu thị trường, phân tích và nội dung giáo dục chỉ nhằm mục đích tham khảo. Không có nội dung nào trên website, dashboard, cảnh báo hay các trao đổi của chúng tôi được xem là tư vấn tài chính, đầu tư, pháp lý hoặc thuế, cũng không phải khuyến nghị mua hay bán bất kỳ chứng khoán hoặc công cụ tài chính nào.</p>
                <p>Giao dịch cổ phiếu, quyền chọn, hợp đồng tương lai và các sản phẩm tài chính khác có rủi ro đáng kể và có thể dẫn đến mất một phần hoặc toàn bộ vốn đầu tư. Kết quả trong quá khứ không đảm bảo cho kết quả trong tương lai, và chúng tôi không cam kết bất kỳ tài khoản nào sẽ đạt lợi nhuận hay thua lỗ tương tự như những gì được thảo luận hoặc hiển thị.</p>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Xác nhận rủi ro</h2>
                <p>Khi sử dụng PhoHoaViet và các dịch vụ của chúng tôi, bạn xác nhận và chấp nhận rằng:</p>
                <ul>
                    <li><strong>Không có lợi nhuận nào được đảm bảo.</strong></li>
                    <li>Kết quả trong quá khứ không đảm bảo cho kết quả trong tương lai.</li>
                    <li>Giao dịch có rủi ro thua lỗ đáng kể.</li>
                    <li>PhoHoaViet không phải là đơn vị tư vấn đầu tư hay công ty môi giới đã đăng ký.</li>
                    <li>Bạn hoàn toàn chịu trách nhiệm về mọi giao dịch và quyết định đầu tư của mình.</li>
                    <li>PhoHoaViet cùng chủ sở hữu, nhân viên và đối tác không chịu trách nhiệm cho bất kỳ khoản lỗ, thiệt hại hay chi phí nào phát sinh từ việc sử dụng dịch vụ.</li>
                </ul>
            </section>
        </div>
    </div>
    @else
    <div class="os-container">
        <div class="os-card os-prose">
            <section>
                <h2>Disclaimer</h2>
                <p>PhoHoaViet provides market data, analysis, and educational content for informational purposes only. Nothing on this website, dashboard, alerts, or communications should be considered financial, investment, legal, or tax advice, nor a recommendation to buy or sell any security or financial instrument.</p>
                <p>Trading stocks, options, futures, and other financial products involves substantial risk and may result in the loss of some or all of your invested capital. Past performance is not indicative of future results, and no representation is made that any account will achieve profits or losses similar to those discussed or displayed.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Risk acknowledgement</h2>
                <p>By using PhoHoaViet and its services, you acknowledge and accept that:</p>
                <ul>
                    <li><strong>No profits are guaranteed.</strong></li>
                    <li>Past performance does not guarantee future results.</li>
                    <li>Trading involves substantial risk of loss.</li>
                    <li>PhoHoaViet is not a registered investment advisor or broker-dealer.</li>
                    <li>You assume full responsibility for all trades and investment decisions.</li>
                    <li>PhoHoaViet and its owners, employees, and affiliates shall not be liable for any losses, damages, or expenses arising from the use of this service.</li>
                </ul>
            </section>
        </div>
    </div>

    @endif

    @include('layouts.section.client.footer')
@endsection
