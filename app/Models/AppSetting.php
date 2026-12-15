<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $table = 'app_settings';
    protected $keyType = 'string';
    public $incrementing = false;
    public const CREATED_AT = null;

    protected $fillable = [
        'id',
        'platform_name',
        'default_currency',
        'vat_rate',
        'tourism_tax_rate',
        'enable_apple_pay',
        'enable_credit_card',
        'enable_stc_pay',
        'enable_bank_transfer',
        'enable_jeeb',
        'enable_kuraimi',
        'enable_pay_on_arrival',
        'notify_new_booking',
        'notify_cancellation',
        'weekly_financial_report',
        'min_app_version',
        'maintenance_mode',
    ];

    protected $casts = [
        'enable_apple_pay' => 'boolean',
        'enable_credit_card' => 'boolean',
        'enable_stc_pay' => 'boolean',
        'enable_bank_transfer' => 'boolean',
        'enable_jeeb' => 'boolean',
        'enable_kuraimi' => 'boolean',
        'enable_pay_on_arrival' => 'boolean',
        'notify_new_booking' => 'boolean',
        'notify_cancellation' => 'boolean',
        'weekly_financial_report' => 'boolean',
        'maintenance_mode' => 'boolean',
    ];
}
