<?php

// Câu báo lỗi tiếng Việt cho form. Quy tắc nào không có ở đây sẽ dùng bản English (fallback_locale = en).
return [
    'accepted' => 'Bạn cần đồng ý với :attribute.',
    'confirmed' => ':Attribute xác nhận không khớp.',
    'current_password' => 'Mật khẩu hiện tại không đúng.',
    'different' => ':Attribute phải khác :other.',
    'email' => ':Attribute không đúng định dạng email.',
    'max' => [
        'string' => ':Attribute không được dài quá :max ký tự.',
    ],
    'min' => [
        'string' => ':Attribute phải có ít nhất :min ký tự.',
    ],
    'required' => 'Vui lòng nhập :attribute.',
    'string' => ':Attribute phải là chuỗi ký tự.',
    'unique' => ':Attribute này đã được sử dụng.',
    'password' => [
        'letters' => ':Attribute phải có ít nhất một chữ cái.',
        'mixed' => ':Attribute phải có ít nhất một chữ hoa và một chữ thường.',
        'numbers' => ':Attribute phải có ít nhất một chữ số.',
        'symbols' => ':Attribute phải có ít nhất một ký tự đặc biệt (vd: !@#$%).',
        'uncompromised' => ':Attribute này đã từng bị lộ trong một vụ rò rỉ dữ liệu. Vui lòng chọn :attribute khác.',
    ],

    'custom' => [],

    'attributes' => [
        'name' => 'họ tên',
        'email' => 'email',
        'password' => 'mật khẩu',
        'password_confirmation' => 'mật khẩu xác nhận',
        'current_password' => 'mật khẩu hiện tại',
        'disclaimer' => 'cam kết rủi ro',
        'token' => 'mã đặt lại',
    ],
];
