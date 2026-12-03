<?php

\App\Core\View::render('emails/security_action', [
    'brand'       => $brand,
    'subtitle'    => 'Bảo mật tài khoản',
    'heading'     => 'Yêu cầu đặt lại mã PIN',
    'username'    => $username,
    'messageHtml' => 'Chúng tôi vừa nhận được yêu cầu đặt lại mã PIN bảo vệ cho tài khoản của bạn. Nhấn vào nút bên dưới để tạo mã PIN mới (hiệu lực trong <strong>' . (int) $minutes . ' phút</strong>):',
    'ctaLabel'    => 'Đặt lại mã PIN',
    'ctaUrl'      => $resetUrl,
    'noteText'    => 'Nếu bạn không thực hiện yêu cầu này, mã PIN hiện tại của bạn vẫn được giữ nguyên và an toàn.',
    'cancelLabel' => 'Không phải bạn yêu cầu? Hủy ngay yêu cầu đặt lại mã PIN',
    'cancelUrl'   => $cancelUrl ?? '',
], null);
