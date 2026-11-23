<?php
// encryption at rest for the Contact Number (SR-13): AES-256 with a random IV for every value

function encryption_key(): string
{
    $hex = (string) config('encryption_key', '');
    if (strlen($hex) !== 64 || !ctype_xdigit($hex)) {
        throw new RuntimeException('encryption_key in config.php must be 64 hex characters');
    }
    return hex2bin($hex);
}

// GCM mode also detects if the stored value was changed
function encrypt_text(string $plain): string
{
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', encryption_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) {
        throw new RuntimeException('Encryption failed');
    }
    // stored as: iv (12 bytes) + tag (16 bytes) + cipher text
    return base64_encode($iv . $tag . $cipher);
}

// null when there is nothing to decrypt or the value does not check out
function decrypt_text(?string $stored): ?string
{
    if ($stored === null || $stored === '') {
        return null;
    }
    $raw = base64_decode($stored, true);
    if ($raw === false || strlen($raw) <= 28) {
        return null;
    }
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', encryption_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? null : $plain;
}
