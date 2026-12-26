<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Core\Settings;
use App\Repositories\Admin\AdminTransferRepository;
use App\Repositories\TopupRepository;

class TopupService
{
    /** @var array<string, string> */
    private const BANK_CODE_MAP = [
        'mb'            => 'MB',
        'mbbank'        => 'MB',
        'mb bank'       => 'MB',
        'quan doi'      => 'MB',
        'vcb'           => 'VCB',
        'vietcombank'   => 'VCB',
        'tcb'           => 'TCB',
        'techcombank'   => 'TCB',
        'acb'           => 'ACB',
        'bidv'          => 'BIDV',
        'icb'           => 'ICB',
        'vietinbank'    => 'ICB',
        'vpbank'        => 'VPB',
        'vpb'           => 'VPB',
        'tpbank'        => 'TPB',
        'tpb'           => 'TPB',
        'sacombank'     => 'STB',
        'stb'           => 'STB',
        'agribank'      => 'VBA',
        'vba'           => 'VBA',
        'vib'           => 'VIB',
        'shb'           => 'SHB',
        'hdbank'        => 'HDB',
        'hdb'           => 'HDB',
        'msb'           => 'MSB',
        'ocb'           => 'OCB',
        'seabank'       => 'SEAB',
        'eximbank'      => 'EIB',
        'lpbank'        => 'LPB',
        'lienvietpost'  => 'LPB',
        'cake'          => 'CAKE',
        'timo'          => 'TIMO',
        'namabank'      => 'NAB',
        'abbank'        => 'ABB',
        'scb'           => 'SCB',
        'shinhan'       => 'SHBVN',
    ];

    /** @var array<string, string> */
    private const SUPPORTED_BANKS = [
        'MBBank'      => 'MB Bank (MB)',
        'Vietcombank' => 'Vietcombank (VCB)',
        'Techcombank' => 'Techcombank (TCB)',
        'ACB'         => 'ACB',
        'BIDV'        => 'BIDV',
        'VietinBank'  => 'VietinBank (ICB)',
        'VPBank'      => 'VPBank (VPB)',
        'TPBank'      => 'TPBank (TPB)',
        'Sacombank'   => 'Sacombank (STB)',
        'Agribank'    => 'Agribank (VBA)',
        'VIB'         => 'VIB',
        'SHB'         => 'SHB',
        'HDBank'      => 'HDBank (HDB)',
        'MSB'         => 'MSB',
        'OCB'         => 'OCB',
        'SeABank'     => 'SeABank (SEAB)',
        'Eximbank'    => 'Eximbank (EIB)',
        'LPBank'      => 'LPBank (LPB)',
        'Cake'        => 'Cake by VPBank',
        'Timo'        => 'Timo',
        'NamABank'    => 'Nam A Bank (NAB)',
        'ABBank'      => 'ABBank (ABB)',
        'SCB'         => 'SCB',
        'Shinhan'     => 'Shinhan Bank (SHBVN)',
    ];

    /**
     * Danh sách ngân hàng Việt Nam chuẩn VietQR dùng cho dropdown cấu hình.
     *
     * @return array<string, string>
     */
    public static function supportedBanks(): array
    {
        return self::SUPPORTED_BANKS;
    }

    public static function normalizePrefix(string $prefix): string
    {
        $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $prefix));
        return $clean !== '' ? substr($clean, 0, 20) : 'NROBK';
    }

    public static function buildTransferCode(int $accountId, string $prefix = 'NROBK'): string
    {
        return self::normalizePrefix($prefix) . max(0, $accountId);
    }

    public static function parseAccountIdFromContent(string $content, string $prefix = 'NROBK'): ?int
    {
        $cleanPrefix = self::normalizePrefix($prefix);
        $quoted      = preg_quote($cleanPrefix, '/');

        // Ưu tiên khớp theo ranh giới từ (chịu khoảng trắng, dấu gạch, dấu chấm, hai chấm)
        if (preg_match('/\b' . $quoted . '[\s\-_:.]*([1-9]\d{0,9})\b/i', $content, $matches) === 1) {
            return (int) $matches[1];
        }

        // Fallback khi ngân hàng ghép dính chuỗi rác trước/sau mã
        if (preg_match('/' . $quoted . '[\s\-_:.]*([1-9]\d{0,9})(?!\d)/i', $content, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    public static function calculateExchangeHongNgoc(int $baseHongNgoc, int $promoPercent = 0): int
    {
        $base  = max(0, $baseHongNgoc);
        $promo = max(0, $promoPercent);
        if ($base === 0 || $promo === 0) {
            return $base;
        }

        return $base + (int) floor($base * $promo / 100);
    }

    public static function resolveVietQrBankCode(string $bankName): string
    {
        $normalized = strtolower(trim($bankName));
        if ($normalized === '') {
            return 'MB';
        }

        if (isset(self::BANK_CODE_MAP[$normalized])) {
            return self::BANK_CODE_MAP[$normalized];
        }

        foreach (self::BANK_CODE_MAP as $needle => $code) {
            if (str_contains($normalized, $needle)) {
                return $code;
            }
        }

        $fallback = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $bankName));
        return $fallback !== '' ? $fallback : 'MB';
    }

    public static function buildVietQrUrl(
        string $bankName,
        string $bankAccount,
        string $bankOwner,
        int $amount,
        string $transferCode,
        string $template = 'compact2'
    ): string {
        $account = (string) preg_replace('/[^A-Za-z0-9]/', '', $bankAccount);
        if ($account === '') {
            return '';
        }

        $bankCode = self::resolveVietQrBankCode($bankName);
        $tpl = in_array($template, ['compact2', 'compact', 'qr_only', 'print'], true)
            ? $template
            : 'compact2';

        $params = [
            'amount'  => max(0, $amount),
            'addInfo' => trim($transferCode),
        ];
        if (trim($bankOwner) !== '') {
            $params['accountName'] = trim($bankOwner);
        }

        return 'https://img.vietqr.io/image/'
            . rawurlencode($bankCode) . '-' . rawurlencode($account) . '-' . $tpl . '.png'
            . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public static function verifySepayAuth(?string $authHeader): bool
    {
        $expected = trim((string) env('SEPAY_WEBHOOK_TOKEN', ''));
        if ($expected === '' || $authHeader === null) {
            return false;
        }

        $header = trim($authHeader);
        if (preg_match('/^Apikey\s+(.+)$/i', $header, $matches) !== 1) {
            return false;
        }

        $provided = trim($matches[1]);
        if ($provided === '') {
            return false;
        }

        return hash_equals($expected, $provided);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{ok: bool, action: string, message: string, transfer_id?: int, synced?: bool}
     */
    public static function processWebhookPayload(array $payload): array
    {
        $transferType = strtolower(trim((string) ($payload['transferType'] ?? '')));
        if ($transferType !== 'in') {
            return [
                'ok'      => true,
                'action'  => 'ignored_outgoing',
                'message' => 'Bỏ qua giao dịch tiền ra.',
            ];
        }

        $amount    = (int) round((float) ($payload['transferAmount'] ?? 0));
        $minAmount = max(1000, (int) Settings::get('topup_min_amount', 10000));
        if ($amount < $minAmount) {
            return [
                'ok'      => true,
                'action'  => 'below_min_amount',
                'message' => "Số tiền {$amount} nhỏ hơn mức tối thiểu {$minAmount}.",
            ];
        }

        $refCode = trim((string) ($payload['referenceCode'] ?? ''));
        $rawId   = trim((string) ($payload['id'] ?? ''));
        $txId    = $refCode !== '' ? $refCode : ($rawId !== '' ? 'SEPAY_' . $rawId : '');
        if ($txId === '') {
            return [
                'ok'      => true,
                'action'  => 'missing_tx_id',
                'message' => 'Thiếu mã giao dịch SePay.',
            ];
        }

        $content  = trim((string) ($payload['content'] ?? $payload['description'] ?? ''));
        $bankName = trim((string) ($payload['gateway'] ?? Settings::get('bank_name', '')));
        $prefix   = (string) Settings::get('topup_prefix', 'NROBK');

        $accountId = self::parseAccountIdFromContent($content, $prefix);
        if ($accountId === null) {
            Logger::warning('SePay webhook không khớp nội dung tài khoản', [
                'tx_id'   => $txId,
                'amount'  => $amount,
                'content' => $content,
            ]);
            return [
                'ok'      => true,
                'action'  => 'unmatched_content',
                'message' => 'Không tìm thấy mã tài khoản trong nội dung chuyển khoản.',
            ];
        }

        $res = TopupRepository::recordIncomingTransfer($txId, $accountId, $amount, $content, $bankName);

        if ($res['status'] === 'duplicate') {
            return [
                'ok'      => true,
                'action'  => 'duplicate',
                'message' => 'Giao dịch đã được xử lý trước đó.',
            ];
        }

        if ($res['status'] === 'account_not_found') {
            Logger::warning('SePay webhook không tìm thấy tài khoản', [
                'tx_id'      => $txId,
                'account_id' => $accountId,
                'amount'     => $amount,
            ]);
            return [
                'ok'      => true,
                'action'  => 'account_not_found',
                'message' => "Không tìm thấy tài khoản #{$accountId}.",
            ];
        }

        $transferId = (int) ($res['transfer_id'] ?? 0);

        if ($res['status'] === 'credited') {
            Logger::info('SePay tự động cộng VNĐ (offline)', [
                'transfer_id' => $transferId,
                'tx_id'       => $txId,
                'account_id'  => $accountId,
                'amount'      => $amount,
            ]);
            return [
                'ok'          => true,
                'action'      => 'credited',
                'message'     => 'Đã cộng VNĐ thành công.',
                'transfer_id' => $transferId,
                'synced'      => false,
            ];
        }

        // Tài khoản đang online -> khóa nguyên tử status = 2 trước khi đẩy qua GameServerBridge
        $serverId = (int) ($res['server_login'] ?? 1);
        return self::syncOnlineTransfer(
            $transferId,
            $accountId,
            $serverId,
            $amount,
            $txId
        );
    }

    /**
     * Đồng bộ cộng VNĐ live cho giao dịch của tài khoản đang online kèm khóa nguyên tử và idempotency_key.
     *
     * @param callable(int): bool|null $claimFn
     * @param callable(int, string, array<string, mixed>): array{synced: bool, message: string, data: array<mixed>, uncertain?: bool}|null $bridgeFn
     * @param callable(int): string|null $markApprovedFn
     * @param callable(int): bool|null $releaseClaimFn
     * @return array{ok: bool, action: string, message: string, transfer_id?: int, synced?: bool}
     */
    public static function syncOnlineTransfer(
        int $transferId,
        int $accountId,
        int $serverId,
        int $amount,
        string $txId = '',
        ?callable $claimFn = null,
        ?callable $bridgeFn = null,
        ?callable $markApprovedFn = null,
        ?callable $releaseClaimFn = null
    ): array {
        $claim = $claimFn ?? static fn (int $id): bool => AdminTransferRepository::claimForOnlineSync($id);
        $bridge = $bridgeFn ?? static fn (int $svId, string $ep, array $pl): array => GameServerBridge::callServer($svId, $ep, $pl);
        $markApproved = $markApprovedFn ?? static fn (int $id): string => AdminTransferRepository::markApprovedAfterOnlineVndSync($id);
        $releaseClaim = $releaseClaimFn ?? static fn (int $id): bool => AdminTransferRepository::releaseOnlineSyncClaim($id);

        if (!$claim($transferId)) {
            Logger::info('SePay bỏ qua đồng bộ vì giao dịch đã được khóa/xử lý bởi luồng khác', [
                'transfer_id' => $transferId,
                'tx_id'       => $txId,
                'account_id'  => $accountId,
            ]);
            return [
                'ok'          => true,
                'action'      => 'already_claiming',
                'message'     => 'Giao dịch đang được đồng bộ hoặc đã xử lý trước đó.',
                'transfer_id' => $transferId,
                'synced'      => false,
            ];
        }

        $sync = $bridge($serverId, '/api/admin/player/sync-account', [
            'account_id'      => $accountId,
            'vnd_delta'       => $amount,
            'idempotency_key' => AdminTransferRepository::buildSyncIdempotencyKey($transferId),
        ]);

        if ($sync['synced']) {
            $mark = $markApproved($transferId);
            Logger::info('SePay tự động cộng VNĐ live (online)', [
                'transfer_id' => $transferId,
                'tx_id'       => $txId,
                'account_id'  => $accountId,
                'server_id'   => $serverId,
                'amount'      => $amount,
                'mark'        => $mark,
            ]);
            return [
                'ok'          => true,
                'action'      => 'credited_live',
                'message'     => 'Đã cộng VNĐ live tới Game Server.',
                'transfer_id' => $transferId,
                'synced'      => true,
            ];
        }

        $uncertain = !empty($sync['uncertain']);
        if (!$uncertain) {
            $releaseClaim($transferId);
            Logger::warning('SePay trả về pending vì không kết nối được Game Server', [
                'transfer_id' => $transferId,
                'tx_id'       => $txId,
                'account_id'  => $accountId,
                'server_id'   => $serverId,
                'amount'      => $amount,
                'bridge_msg'  => $sync['message'],
            ]);
            return [
                'ok'          => true,
                'action'      => 'pending_manual',
                'message'     => 'Đã lưu giao dịch chờ duyệt bù (Game Server chưa phản hồi).',
                'transfer_id' => $transferId,
                'synced'      => false,
            ];
        }

        Logger::warning('SePay giữ trạng thái Đang đồng bộ (2) do timeout không xác định', [
            'transfer_id' => $transferId,
            'tx_id'       => $txId,
            'account_id'  => $accountId,
            'server_id'   => $serverId,
            'amount'      => $amount,
            'bridge_msg'  => $sync['message'],
        ]);

        return [
            'ok'          => true,
            'action'      => 'syncing_uncertain',
            'message'     => 'Đồng bộ gặp timeout không xác định — giữ trạng thái Đang đồng bộ để thử lại an toàn.',
            'transfer_id' => $transferId,
            'synced'      => false,
        ];
    }
}
