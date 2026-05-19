<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use Defuse\Crypto\Key;

$dir = __DIR__ . '/secrets';
if (!is_dir($dir)) {
    mkdir($dir, 0700, true);
}

$privateKey = openssl_pkey_new([
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
]);

openssl_pkey_export($privateKey, $privateKeyPem);
$publicKeyPem  = openssl_pkey_get_details($privateKey)['key'];
$encryptionKey = Key::createNewRandomKey()->saveToAsciiSafeString();

file_put_contents($dir . '/private.key', $privateKeyPem);
file_put_contents($dir . '/public.key', $publicKeyPem);
file_put_contents($dir . '/encryption.key', $encryptionKey);
chmod($dir . '/private.key', 0600);
chmod($dir . '/public.key', 0600);
chmod($dir . '/encryption.key', 0600);

echo "Keys written to secrets/\n";
