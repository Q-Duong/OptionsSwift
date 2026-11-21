// document.addEventListener("contextmenu", function (e) {
//     e.preventDefault();
// });
// document.addEventListener("keydown", function (e) {
//     if (e.keyCode === 123) {
//         e.preventDefault();
//         return false;
//     }
//     if (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74)) {
//         e.preventDefault();
//         return false;
//     }
//     if (e.ctrlKey && e.keyCode === 85) {
//         e.preventDefault();
//         return false;
//     }
//     if (e.ctrlKey && e.keyCode === 83) {
//         e.preventDefault();
//         return false;
//     }
// });

// document.addEventListener("contextmenu", (e) => e.preventDefault());
// document.addEventListener("keydown", function (e) {
//     if (
//         e.keyCode === 123 ||
//         (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74)) ||
//         (e.ctrlKey && e.keyCode === 85)
//     ) {
//         e.preventDefault();
//         return false;
//     }
// });

// setInterval(function () {
//     debugger;
// }, 50);

document.addEventListener("DOMContentLoaded", function () {
    function attachLoadingEffect(formId, btnId, loadingText) {
        const form = document.getElementById(formId);
        const btn = document.getElementById(btnId);

        if (form && btn) {
            form.addEventListener("submit", function () {
                const textSpan = btn.querySelector(".btn-text");
                btn.classList.add("is-loading");
                if (textSpan) {
                    textSpan.innerText = loadingText;
                }
            });
        }
    }

    const T = window.OS_I18N || {};
    attachLoadingEffect("formLogin", "btnLogin", T.authenticating || "Authenticating...");
    attachLoadingEffect("formRegister", "btnRegister", T.creating || "Creating...");
    attachLoadingEffect("formForgot", "btnForgot", T.sending || "Sending...");
    attachLoadingEffect("formReset", "btnReset", T.saving || "Saving...");
    attachLoadingEffect("formChangePassword", "btnChangePassword", T.saving || "Saving...");

    // Nút mua mới / dùng thử: chuyển sang trang Stripe Checkout (trang đó là bước xác nhận) -> chỉ hiện trạng thái đang xử lý.
    // Đổi gói khi đang có gói dùng form .form-plan-change ở trang Pricing (có hộp xác nhận số tiền riêng).
    const pricingForms = document.querySelectorAll(".form-pricing");
    pricingForms.forEach(function (form) {
        form.addEventListener("submit", function () {
            const btn = form.querySelector(".btn-pricing-neon, .btn-pricing-outline, .btn-trial");
            if (btn) {
                btn.classList.add("is-loading");
                const textSpan = btn.querySelector(".btn-text");
                if (textSpan) {
                    textSpan.innerText = (window.OS_I18N || {}).processing || "PROCESSING...";
                }
            }
        });
    });

    // Menu điều hướng trên mobile
    const navToggle = document.getElementById("osNavToggle");
    const nav = document.getElementById("osNav");
    if (navToggle && nav) {
        navToggle.addEventListener("click", function () {
            const open = nav.classList.toggle("open");
            navToggle.setAttribute("aria-expanded", open ? "true" : "false");
        });
    }

    // Trang chủ: đánh dấu mục menu (Features / Pricing) theo phần đang xem
    const spyLinks = document.querySelectorAll(".os-nav-links a[data-spy]");
    const spySections = Array.from(spyLinks)
        .map((a) => document.getElementById(a.dataset.spy))
        .filter(Boolean);
    if (spySections.length && "IntersectionObserver" in window) {
        const setActive = (id) => {
            spyLinks.forEach((a) => a.classList.toggle("active", a.dataset.spy === id));
        };
        const visible = new Map();
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((e) => visible.set(e.target.id, e.isIntersecting));
                const current = spySections.find((sec) => visible.get(sec.id));
                setActive(current ? current.id : null);
            },
            { rootMargin: "-45% 0px -50% 0px" } // phần nằm giữa màn hình được coi là đang xem
        );
        spySections.forEach((sec) => observer.observe(sec));
        spyLinks.forEach((a) => a.addEventListener("click", () => {
            setActive(a.dataset.spy);
            if (nav) nav.classList.remove("open");
        }));
    }

    // Điều kiện mật khẩu: tô xanh từng mục khi gõ (khớp Password::defaults() phía server)
    const pwChecks = {
        len: (v) => v.length >= 8,
        upper: (v) => /[A-Z]/.test(v),
        lower: (v) => /[a-z]/.test(v),
        num: (v) => /[0-9]/.test(v),
        sym: (v) => /[^A-Za-z0-9]/.test(v),
    };
    document.querySelectorAll("[data-pw-rules]").forEach(function (list) {
        const input = document.getElementById(list.dataset.pwRules);
        if (!input) return;
        const update = () => {
            list.querySelectorAll("li[data-rule]").forEach((li) => {
                li.classList.toggle("ok", pwChecks[li.dataset.rule](input.value));
            });
        };
        input.addEventListener("input", update);
        update();
    });

    // Nút "Cancel" trong ô sửa tại chỗ: khôi phục giá trị cũ và thu gọn lại
    document.querySelectorAll("[data-close-details]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            const details = btn.closest("details");
            const form = btn.closest("form");
            if (form) form.reset();
            if (details) details.open = false;
        });
    });
});
