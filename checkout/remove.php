<?php

$cartId = filter_input(INPUT_GET, 'cart_id', FILTER_VALIDATE_INT);

if ($cartId === false || $cartId === null || $cartId < 1) {
    http_response_code(400);
    exit('Invalid cart item.');
}

header('Location: ../cart/remove.php?cart_id=' . $cartId, true, 303);
exit;

