<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class Bank extends Model
{
    use HasFactory, HasSiteScope;

    const API_PROVIDER_CODERENT = 'coderent';

    protected $fillable = [
        'site_id',
        'name',
        'code',
        'api_provider',
        'account_number',
        'account_name',
        'api_token',
        'icon',
        'is_active',
    ];

    protected $hidden = [
        'api_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];



    /** Mã ngân hàng SPAY5S.COM V2 (SPAY5S.COM) */
    public static function getSupportedCodesForCoderent(): array
    {
        return [
            'VCB' => 'Vietcombank',
            'BIDV' => 'BIDV',
            'OCB' => 'OCB (Phương Đông)',
            'MB' => 'MB Bank',
            'TCB' => 'Techcombank',
            'ACB' => 'ACB',
            'VPB' => 'VPBank',
            'TPB' => 'TP Bank',
            'EIB' => 'Eximbank',
            'MSB' => 'MSB (Hàng Hải)',
            'VTLMONEY' => 'Viettel Money',
            'SEAB' => 'SEAB (Đông Nam Á)',
            'THESIEURE' => 'TheSieuRe',
            'ZALOPAY' => 'ZaloPay',
            'TPBANK' => 'TP Bank (TPBANK)',
            'MBBANK' => 'MB Bank (MBBANK)',
        ];
    }

    /** Toàn bộ mã code => label (validation, danh sách gộp) */
    public static function getSupportedCodes(): array
    {
        return self::getSupportedCodesForCoderent();
    }

    /** Base URL SPAY5S V2 (ưu tiên dùng) */
    const SPAY5S_V2_BASE = 'https://gateway.spay5s.com/';

    /** Endpoint lịch sử giao dịch SPAY5S V2 theo mã ngân hàng. */
    public function getSpay5sHistoryV2Url(): ?string
    {
        if ($this->api_provider !== self::API_PROVIDER_CODERENT) {
            return null;
        }

        $endpointMap = [
            'VCB' => 'historyapivcbv2',
            'BIDV' => 'historyapibidvv2',
            'OCB' => 'historyapiocbv2',
            'MB' => 'historyapimbbankv2',
            'TCB' => 'historyapitechcombankv2',
            'ACB' => 'historyapiacbv2',
            'VPB' => 'historyapivpbankv2',
            'TPB' => 'historyapitpbankv2',
            'TPBANK' => 'historyapitpbankv2',
            'MBBANK' => 'historyapimbbankv2',
            'EIB' => 'historyapieximbankv2',
            'MSB' => 'historyapimsbv2',
            'VTLMONEY' => 'historyapiviettelmoneyv2',
            'SEAB' => 'historyapiseabankv2',
            'THESIEURE' => 'historyapithesieurev2',
            'ZALOPAY' => 'historyapizalopayv2',
        ];
        $endpoint = $endpointMap[strtoupper((string) $this->code)] ?? null;

        return $endpoint
            ? rtrim(self::SPAY5S_V2_BASE, '/') . '/' . $endpoint . '/'
            : null;
    }

    /** Tương thích với code cũ; URL thực tế đã chuyển sang . */
    public function getCoderentHistoryV2Url(): ?string
    {
        return $this->getSpay5sHistoryV2Url();
    }
    /** Nhãn hiển thị api_provider */
    public function getApiProviderLabel(): string
    {
        return $this->api_provider === self::API_PROVIDER_CODERENT ? 'SPAY5S.COM' : 'Khác';
    }

    /**
     * Get SePay bank name for QR code (chỉ ngân hàng SePay hỗ trợ)
     */
    public function getSePayBankName()
    {
        $names = [
            'TPBANK' => 'TPBank',
            'TPB' => 'TPBank',
            'VCB' => 'Vietcombank',
            'ACB' => 'ACB',
            'MBBANK' => 'MBBank',
            'MB' => 'MBBank',
            'BIDV' => 'BIDV',
        ];
        return $names[$this->code] ?? null;
    }

    /**
     * Mã ngân hàng VietQR (Napas) dùng cho img.vietqr.io – chỉ bank VietQR hỗ trợ.
     */
    public function getVietQrBankId(): ?string
    {
        $map = [
            'VCB' => 'VCB',
            'BIDV' => 'BIDV',
            'TCB' => 'TCB',
            'MB' => 'MB',
            'MBBANK' => 'MB',
            'ACB' => 'ACB',
            'OCB' => 'OCB',
            'TPB' => 'TPB',
            'TPBANK' => 'TPB',
            'VPB' => 'VPB',
            'EIB' => 'EIB',
            'MSB' => 'MSB',
            'SEAB' => 'SEAB',
        ];
        return $map[$this->code] ?? null;
    }

    /**
     * URL ảnh QR thanh toán: SPAY5S dùng VietQR, mặc định dùng SePay.
     */
    public function getQRCodeUrl($amount = null, $description = null)
    {
        if ($this->api_provider === self::API_PROVIDER_CODERENT) {
            $vqBankId = $this->getVietQrBankId();
            if ($vqBankId && $this->account_number) {
                $path = $vqBankId . '-' . preg_replace('/\s+/', '', $this->account_number) . '-compact2.png';
                $url = 'https://img.vietqr.io/image/' . $path . '?accountName=' . urlencode($this->account_name ?? '');
                if ($amount !== null && $amount !== '') {
                    $url .= '&amount=' . (int) $amount;
                }
                if ($description !== null && $description !== '') {
                    $url .= '&addInfo=' . urlencode($description);
                }
                return $url;
            }
            // SPAY5S nhưng không có VietQR (VTLMONEY, ZALOPAY, THESIEURE...) → fallback SePay nếu có
        }

        $bankName = $this->getSePayBankName();
        if (!$bankName) {
            return null;
        }

        $url = 'https://qr.sepay.vn/img?acc=' . urlencode($this->account_number) . '&bank=' . urlencode($bankName);
        if ($amount !== null && $amount !== '') {
            $url .= '&amount=' . (int) $amount;
        }
        if ($description !== null && $description !== '') {
            $url .= '&des=' . urlencode($description);
        }

        return $url;
    }

    /**
     * Get active banks
     */
    public static function getActive()
    {
        return static::where('is_active', true)->get();
    }

    /**
     * Relationship with deposits
     */
    public function deposits()
    {
        return $this->hasMany(Deposit::class);
    }

    /** Accessors/Mutators cho Class Acb.php sử dụng API trực tiếp (Lưu JSON vào api_token) */
    public function getBankAccountAttribute()
    {
        $data = json_decode($this->api_token, true);
        return $data['username'] ?? null;
    }

    public function getBankPasswordAttribute()
    {
        $data = json_decode($this->api_token, true);
        return $data['password'] ?? null;
    }

    public function getTokenAttribute()
    {
        $data = json_decode($this->api_token, true);
        return $data['accessToken'] ?? null;
    }

    public function setTokenAttribute($value)
    {
        $data = json_decode($this->api_token, true) ?: [];
        $data['accessToken'] = $value;
        $this->api_token = json_encode($data);
    }
}
