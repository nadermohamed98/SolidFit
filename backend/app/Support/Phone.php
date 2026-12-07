<?php

namespace App\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

class Phone
{
    /** Normalise user input ("010 1234 5678", "+201012345678") to E.164, or null if invalid / not a mobile. */
    public static function normalize(?string $input, ?string $region = null): ?string
    {
        if (! $input) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();

        try {
            $number = $util->parse($input, $region ?? config('solidfit.default_region'));
        } catch (NumberParseException) {
            return null;
        }

        if (! $util->isValidNumber($number)) {
            return null;
        }

        $type = $util->getNumberType($number);
        if (! in_array($type, [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true)) {
            return null;
        }

        return $util->format($number, PhoneNumberFormat::E164);
    }

    /** "+201142036896" → "+20 11 42036896" (international format; unchanged if it can't be parsed). */
    public static function pretty(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();

        try {
            return $util->format($util->parse($phone, config('solidfit.default_region')), PhoneNumberFormat::INTERNATIONAL);
        } catch (NumberParseException) {
            return $phone;
        }
    }

    /**
     * For showing a number next to Arabic text: the pretty form wrapped in a left-to-right isolate,
     * so right-to-left pages show "+20 11 42036896" instead of "201142036896+".
     */
    public static function display(?string $phone): ?string
    {
        $pretty = self::pretty($phone);

        return $pretty === null ? null : "\u{2066}{$pretty}\u{2069}";
    }
}
