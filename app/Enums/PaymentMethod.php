<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Mada = 'mada';
    case StcPay = 'stc_pay';
    case ApplePay = 'apple_pay';
    case BankTransfer = 'bank_transfer';
    case CreditCard = 'credit_card';
    case Jeeb = 'jeeb';
    case Kuraimi = 'kuraimi';
    case Tabby = 'tabby';
    case Tamara = 'tamara';
    case PayOnArrival = 'pay_on_arrival';
}
