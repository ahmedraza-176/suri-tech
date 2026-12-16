<?php

function normalizeContactPhoneNumber(string $phone, string $countryCode, array $allowedCountryCodes): ?string
{
    if ($phone === '') {
        return '';
    }

    if (!in_array($countryCode, $allowedCountryCodes, true)) {
        return null;
    }

    $phoneDigits = preg_replace('/\D+/', '', $phone);
    if ($phoneDigits === null) {
        return null;
    }

    $countryDigits = substr($countryCode, 1);
    $isInternationalInput = strpos($phone, '+') === 0
        || preg_match('/^\s*00/', $phone) === 1;

    if (strpos($phoneDigits, '00') === 0 && $isInternationalInput) {
        $phoneDigits = substr($phoneDigits, 2);
    }

    if ($isInternationalInput) {
        if (strpos($phoneDigits, $countryDigits) !== 0) {
            return null;
        }

        $phoneDigits = substr($phoneDigits, strlen($countryDigits));
    } elseif (
        strpos($phoneDigits, $countryDigits) === 0 &&
        strlen($phoneDigits) > strlen($countryDigits) + 6
    ) {
        $phoneDigits = substr($phoneDigits, strlen($countryDigits));
    } elseif (strpos($phoneDigits, '0') === 0) {
        $phoneDigits = substr($phoneDigits, 1);
    }

    if (strpos($phoneDigits, '0') === 0) {
        $phoneDigits = substr($phoneDigits, 1);
    }

    $internationalPhone = $countryCode . $phoneDigits;

    return preg_match('/^\+[1-9]\d{6,14}$/D', $internationalPhone)
        ? $internationalPhone
        : null;
}
