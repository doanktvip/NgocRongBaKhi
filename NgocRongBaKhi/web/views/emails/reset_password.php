<?php

\App\Core\View::render('emails/security_action', [
    'brand'       => $brand,
    'subtitle'    => 'Bảo mật tài khoản',
    'heading'     => 'Yêu cầu đặt lại mật khẩu',
    'username'    => $username,
    'messageHtml' => 'Chúng tôi vừa nhận được yêu cầu khôi phục mật khẩu cho tài khoản của bạn. Nhấn vào nút bên dưới để xác nhận và tạo mật khẩu mới (hiệu lực trong <strong>' . (int) $minutes . ' phút</strong>):',
    'ctaLabel'    => 'Đặt lại mật khẩu',
    'ctaUrl'      => $resetUrl,
    'noteText'    => 'Nếu bạn không thực hiện yêu cầu này, mật khẩu hiện tại của bạn vẫn an toàn.',
    'cancelLabel' => 'Không phải bạn yêu cầu? Hủy ngay yêu cầu đặt lại mật khẩu',
    'cancelUrl'   => $cancelUrl ?? '',
], null);
