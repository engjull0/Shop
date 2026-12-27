<?php
require dirname(__DIR__) . '/includes/functions.php';

session_start();

$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$check(e('<script>alert("x")</script>') === '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', 'HTML output must be escaped.');
$check(parseMoney('12.50') === '12.50', 'Money must be normalized to two decimal places.');
$check(parseMoney('99999999999.00') === null, 'Money must fit the database precision.');
$check(parseMoney('1.234') === null, 'Money must reject precision beyond cents.');
$check(parseMoney('-1.00') === null, 'Money must reject negative amounts.');
$token = csrfToken();
$check(strlen($token) === 64, 'CSRF tokens must contain 32 random bytes.');
$check(str_contains(csrfField(), 'name="csrf_token" value="' . $token . '"'), 'CSRF fields must include the active session token.');
$check(productImageUrl('../private.jpg') === 'uploads/private.jpg', 'Product image paths must not traverse directories.');
$check(productImageUrl(null) === 'assets/placeholder.svg', 'Products without images need a visible fallback.');

setFlash('test', 'one-time message');
$check(takeFlash('test') === 'one-time message', 'Flash messages must be readable once.');
$check(takeFlash('test') === null, 'Flash messages must be removed after reading.');

echo "Smoke tests passed.\n";
