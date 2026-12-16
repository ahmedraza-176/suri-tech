<?php

function getStoreShippingSettings(mysqli $conn): array
{
    try {
        $settingsResult = mysqli_query(
            $conn,
            "SELECT
                free_shipping_enabled,
                free_shipping_minimum_order
             FROM shipping_settings
             WHERE id = 1
             LIMIT 1"
        );
    } catch (mysqli_sql_exception $exception) {
        error_log('Shipping settings query failed: ' . $exception->getMessage());
        throw new RuntimeException('Unable to load shipping settings.', 0, $exception);
    }

    if (!$settingsResult) {
        error_log('Shipping settings query failed: ' . mysqli_error($conn));
        throw new RuntimeException('Unable to load shipping settings.');
    }

    $settings = mysqli_fetch_assoc($settingsResult);
    mysqli_free_result($settingsResult);

    if (!$settings) {
        error_log('Shipping settings row is missing.');
        throw new RuntimeException('Shipping settings have not been initialized.');
    }

    try {
        $cityFeesResult = mysqli_query(
            $conn,
            "SELECT city_key, delivery_fee
             FROM shipping_city_fees
             ORDER BY city_name ASC"
        );
    } catch (mysqli_sql_exception $exception) {
        error_log('City shipping fees query failed: ' . $exception->getMessage());
        throw new RuntimeException('Unable to load shipping settings.', 0, $exception);
    }

    if (!$cityFeesResult) {
        error_log('City shipping fees query failed: ' . mysqli_error($conn));
        throw new RuntimeException('Unable to load shipping settings.');
    }

    $cityFees = [];
    while ($cityFee = mysqli_fetch_assoc($cityFeesResult)) {
        $cityFees[$cityFee['city_key']] = (float) $cityFee['delivery_fee'];
    }
    mysqli_free_result($cityFeesResult);

    return [
        'free_shipping_enabled' => (bool) $settings['free_shipping_enabled'],
        'free_shipping_minimum_order' => (float) $settings['free_shipping_minimum_order'],
        'city_fees' => $cityFees,
    ];
}

function isStoreFreeShippingEligible(float $eligibleSubtotal, array $settings): bool
{
    return $settings['free_shipping_enabled']
        && $eligibleSubtotal >= $settings['free_shipping_minimum_order'];
}

function normalizeStoreShippingCity(string $city): string
{
    $city = trim($city);

    return function_exists('mb_strtolower')
        ? mb_strtolower($city, 'UTF-8')
        : strtolower($city);
}

function calculateStoreShippingFee(
    float $eligibleSubtotal,
    string $city,
    array $settings
): ?float {
    if (isStoreFreeShippingEligible($eligibleSubtotal, $settings)) {
        return 0.0;
    }

    $normalizedCity = normalizeStoreShippingCity($city);

    if ($normalizedCity === '') {
        return null;
    }

    return $settings['city_fees'][$normalizedCity] ?? null;
}
