<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Core;

class Constants
{
    // Payment Statuses
    public const STATUS_INITIATED = 'initiated';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_GUARANTEED = 'guaranteed';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REVERSED = 'reversed';

    public const VALID_STATUSES = [
        self::STATUS_INITIATED,
        self::STATUS_PROCESSED,
        self::STATUS_GUARANTEED,
        self::STATUS_DELIVERED,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
        self::STATUS_REVERSED,
    ];

    // Event Types
    public const EVENT_TYPE_INITIATED = 'initiated';

    public const EVENT_TYPE_PROCESSED = 'processed';

    public const EVENT_TYPE_GUARANTEED = 'guaranteed';

    public const EVENT_TYPE_DELIVERED = 'delivered';

    public const EVENT_TYPE_FAILED = 'failed';

    public const EVENT_TYPE_CANCELLED = 'cancelled';

    public const EVENT_TYPE_REVERSED = 'reversed';

    public const VALID_EVENT_TYPES = [
        self::EVENT_TYPE_INITIATED,
        self::EVENT_TYPE_PROCESSED,
        self::EVENT_TYPE_GUARANTEED,
        self::EVENT_TYPE_DELIVERED,
        self::EVENT_TYPE_FAILED,
        self::EVENT_TYPE_CANCELLED,
        self::EVENT_TYPE_REVERSED,
    ];

    // Event Resources
    public const EVENT_RESOURCE_PAYMENTS = 'payments';

    public const EVENT_RESOURCE_CHARGES = 'charges';

    public const EVENT_RESOURCE_MANDATES = 'mandates';

    public const VALID_EVENT_RESOURCES = [
        self::EVENT_RESOURCE_PAYMENTS,
        self::EVENT_RESOURCE_CHARGES,
        self::EVENT_RESOURCE_MANDATES,
    ];

    // Payment Method Types
    public const PAYMENT_METHOD_BANK_TRANSFER = 'bank_transfer';

    public const PAYMENT_METHOD_ONLINE = 'online';

    public const PAYMENT_METHOD_CARD = 'card';

    public const PAYMENT_METHOD_DIRECT_DEBIT = 'direct_debit';

    public const PAYMENT_METHOD_529_PAYMENT = '529_payment';

    public const VALID_PAYMENT_METHODS = [
        self::PAYMENT_METHOD_BANK_TRANSFER,
        self::PAYMENT_METHOD_ONLINE,
        self::PAYMENT_METHOD_CARD,
        self::PAYMENT_METHOD_DIRECT_DEBIT,
        self::PAYMENT_METHOD_529_PAYMENT,
    ];

    // Card Brands
    public const CARD_BRAND_VISA = 'visa';

    public const CARD_BRAND_MASTERCARD = 'mastercard';

    public const CARD_BRAND_AMEX = 'amex';

    public const VALID_CARD_BRANDS = [
        self::CARD_BRAND_VISA,
        self::CARD_BRAND_MASTERCARD,
        self::CARD_BRAND_AMEX,
    ];

    // Card Classifications
    public const CARD_CLASSIFICATION_CREDIT = 'credit';

    public const CARD_CLASSIFICATION_DEBIT = 'debit';

    public const VALID_CARD_CLASSIFICATIONS = [
        self::CARD_CLASSIFICATION_CREDIT,
        self::CARD_CLASSIFICATION_DEBIT,
    ];

    // Cancellation Reasons
    public const CANCELLATION_REASON_EXPIRED = 'expired';

    public const CANCELLATION_REASON_CANCELLED_BY_USER = 'cancelled_by_user';

    public const CANCELLATION_REASON_REJECTED = 'rejected';

    public const CANCELLATION_REASON_DUPLICATED = 'duplicated';

    public const VALID_CANCELLATION_REASONS = [
        self::CANCELLATION_REASON_EXPIRED,
        self::CANCELLATION_REASON_CANCELLED_BY_USER,
        self::CANCELLATION_REASON_REJECTED,
        self::CANCELLATION_REASON_DUPLICATED,
    ];

    // HTTP Headers
    public const HEADER_CONTENT_TYPE = 'Content-Type';

    public const HEADER_AUTHORIZATION = 'Authorization';

    public const HEADER_USER_AGENT = 'User-Agent';

    public const HEADER_FLYWIRE_DIGEST = 'X-Flywire-Digest';

    // Content Types
    public const CONTENT_TYPE_JSON = 'application/json';

    public const CONTENT_TYPE_FORM = 'application/x-www-form-urlencoded';

    // Common ISO Alpha-2 Country Codes
    public const VALID_COUNTRY_CODES = [
        'AD', 'AE', 'AF', 'AG', 'AI', 'AL', 'AM', 'AO', 'AR', 'AS', 'AT',
        'AU', 'AW', 'AX', 'AZ', 'BA', 'BB', 'BD', 'BE', 'BF', 'BG', 'BH', 'BI',
        'BJ', 'BL', 'BM', 'BN', 'BO', 'BQ', 'BR', 'BS', 'BT', 'BV', 'BW', 'BY',
        'BZ', 'CA', 'CC', 'CD', 'CF', 'CG', 'CH', 'CI', 'CK', 'CL', 'CM', 'CN',
        'CO', 'CR', 'CU', 'CV', 'CW', 'CX', 'CY', 'CZ', 'DE', 'DJ', 'DK', 'DM',
        'DO', 'DZ', 'EC', 'EE', 'EG', 'EH', 'ER', 'ES', 'ET', 'FI', 'FJ', 'FK',
        'FM', 'FO', 'FR', 'GA', 'GB', 'GD', 'GE', 'GF', 'GG', 'GH', 'GI', 'GL',
        'GM', 'GN', 'GP', 'GQ', 'GR', 'GS', 'GT', 'GU', 'GW', 'GY', 'HK', 'HM',
        'HN', 'HR', 'HT', 'HU', 'ID', 'IE', 'IL', 'IM', 'IN', 'IO', 'IQ', 'IR',
        'IS', 'IT', 'JE', 'JM', 'JO', 'JP', 'KE', 'KG', 'KH', 'KI', 'KM', 'KN',
        'KP', 'KR', 'KW', 'KY', 'KZ', 'LA', 'LB', 'LC', 'LI', 'LK', 'LR', 'LS',
        'LT', 'LU', 'LV', 'LY', 'MA', 'MC', 'MD', 'ME', 'MF', 'MG', 'MH', 'MK',
        'ML', 'MM', 'MN', 'MO', 'MP', 'MQ', 'MR', 'MS', 'MT', 'MU', 'MV', 'MW',
        'MX', 'MY', 'MZ', 'NA', 'NC', 'NE', 'NF', 'NG', 'NI', 'NL', 'NO', 'NP',
        'NR', 'NU', 'NZ', 'OM', 'PA', 'PE', 'PF', 'PG', 'PH', 'PK', 'PL', 'PM',
        'PN', 'PR', 'PS', 'PT', 'PW', 'PY', 'QA', 'RE', 'RO', 'RS', 'RU', 'RW',
        'SA', 'SB', 'SC', 'SD', 'SE', 'SG', 'SH', 'SI', 'SJ', 'SK', 'SL', 'SM',
        'SN', 'SO', 'SR', 'SS', 'ST', 'SV', 'SX', 'SY', 'SZ', 'TC', 'TD', 'TF',
        'TG', 'TH', 'TJ', 'TK', 'TL', 'TM', 'TN', 'TO', 'TR', 'TT', 'TV', 'TW',
        'TZ', 'UA', 'UG', 'UM', 'US', 'UY', 'UZ', 'VA', 'VC', 'VE', 'VG', 'VI',
        'VN', 'VU', 'WF', 'WS', 'YE', 'YT', 'ZA', 'ZM', 'ZW',
    ];

    // Common ISO 4217 Currency Codes
    public const VALID_CURRENCY_CODES = [
        'AED', 'AFN', 'ALL', 'AMD', 'ANG', 'AOA', 'ARS', 'AUD', 'AWG', 'AZN',
        'BAM', 'BBD', 'BDT', 'BGN', 'BHD', 'BIF', 'BMD', 'BND', 'BOB', 'BRL',
        'BSD', 'BTN', 'BWP', 'BYN', 'BZD', 'CAD', 'CDF', 'CHF', 'CLP', 'CNY',
        'COP', 'CRC', 'CUC', 'CUP', 'CVE', 'CZK', 'DJF', 'DKK', 'DOP', 'DZD',
        'EGP', 'ERN', 'ETB', 'EUR', 'FJD', 'FKP', 'GBP', 'GEL', 'GHS', 'GIP',
        'GMD', 'GNF', 'GTQ', 'GYD', 'HKD', 'HNL', 'HRK', 'HTG', 'HUF', 'IDR',
        'ILS', 'INR', 'IQD', 'IRR', 'ISK', 'JMD', 'JOD', 'JPY', 'KES', 'KGS',
        'KHR', 'KMF', 'KPW', 'KRW', 'KWD', 'KYD', 'KZT', 'LAK', 'LBP', 'LKR',
        'LRD', 'LSL', 'LYD', 'MAD', 'MDL', 'MGA', 'MKD', 'MMK', 'MNT', 'MOP',
        'MRU', 'MUR', 'MVR', 'MWK', 'MXN', 'MYR', 'MZN', 'NAD', 'NGN', 'NIO',
        'NOK', 'NPR', 'NZD', 'OMR', 'PAB', 'PEN', 'PGK', 'PHP', 'PKR', 'PLN',
        'PYG', 'QAR', 'RON', 'RSD', 'RUB', 'RWF', 'SAR', 'SBD', 'SCR', 'SDG',
        'SEK', 'SGD', 'SHP', 'SLE', 'SLL', 'SOS', 'SRD', 'STN', 'SYP', 'SZL',
        'THB', 'TJS', 'TMT', 'TND', 'TOP', 'TRY', 'TTD', 'TVD', 'TWD', 'TZS',
        'UAH', 'UGX', 'USD', 'UYU', 'UZS', 'VED', 'VES', 'VND', 'VUV', 'WST',
        'XAF', 'XCD', 'XDR', 'XOF', 'XPF', 'YER', 'ZAR', 'ZMW', 'ZWL',
    ];

    // Callback retry settings
    public const CALLBACK_RETRY_DELAYS = [180, 1800, 10800]; // 3 minutes, 30 minutes, 3 hours

    // Default timeouts
    public const DEFAULT_TIMEOUT = 30;

    public const DEFAULT_CONNECT_TIMEOUT = 10;

    // Maximum values
    public const MAX_AMOUNT = 999999999; // Maximum amount in subunits

    public const MAX_DAYS_TO_EXPIRE = 90;

    public const MIN_DAYS_TO_EXPIRE = 1;

    // Shared secret length
    public const SHARED_SECRET_LENGTH = 24;

    // Valid locales
    public const VALID_LOCALES = [
        'en', 'ja', 'zh-CN', 'es-ES', 'fr-FR', 'ko', 'pt-PT', 'cy-GB', 'ar', 'id', 'vi',
    ];
}
