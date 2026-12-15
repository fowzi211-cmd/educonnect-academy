<?php

namespace App\Support;

class WhatsApp
{
    /** Dialling codes for numbers typed locally (starting with 0 or without a code). */
    private const CODES = [
        'sudan' => '249', 'السودان' => '249',
        'saudi' => '966', 'ksa' => '966', 'السعودية' => '966',
        'egypt' => '20', 'مصر' => '20',
        'emirates' => '971', 'uae' => '971', 'الإمارات' => '971',
        'qatar' => '974', 'قطر' => '974',
        'oman' => '968', 'عمان' => '968',
    ];

    /** A wa.me chat link, or null when there is no usable number. Sudan is assumed if the country is unknown. */
    public static function link(?string $phone, ?string $country = null): ?string
    {
        $raw = strtr((string) $phone, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        $international = str_starts_with(trim($raw), '+');
        $digits = preg_replace('/\D+/', '', $raw);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
            $international = true;
        }

        if (strlen($digits) < 8) {
            return null;
        }

        if (! $international && (str_starts_with($digits, '0') || strlen($digits) <= 9)) {
            $code = '249';
            $country = mb_strtolower((string) $country);

            foreach (self::CODES as $name => $dialling) {
                if (str_contains($country, $name)) {
                    $code = $dialling;
                    break;
                }
            }

            $digits = $code.ltrim($digits, '0');
        }

        return 'https://wa.me/'.$digits;
    }
}