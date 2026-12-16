<?php

function calculateCartQuantityToAdd(
    int $requestedQuantity,
    int $currentQuantity,
    bool $checkoutIntent
): int {
    if (!$checkoutIntent) {
        return $requestedQuantity;
    }

    return max(0, $requestedQuantity - $currentQuantity);
}
