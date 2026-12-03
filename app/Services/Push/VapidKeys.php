<?php

namespace App\Services\Push;

use RuntimeException;

/**
 * Membuat pasangan kunci VAPID (P-256) dalam format base64url yang dipakai Web Push.
 * Di Windows, OpenSSL PHP sering tidak menemukan openssl.cnf; config bawaan PHP dicoba otomatis.
 */
class VapidKeys
{
    /** @return array{publicKey: string, privateKey: string} */
    public static function generate(): array
    {
        $options = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
        $key = @openssl_pkey_new($options);

        if ($key === false) {
            foreach ([getenv('OPENSSL_CONF') ?: null, dirname(PHP_BINARY).'/extras/ssl/openssl.cnf'] as $config) {
                if ($config && is_file($config) && ($key = @openssl_pkey_new($options + ['config' => $config])) !== false) {
                    break;
                }
            }
        }

        if ($key === false) {
            throw new RuntimeException('OpenSSL gagal membuat kunci EC. Set variabel OPENSSL_CONF ke file openssl.cnf.');
        }

        $ec = openssl_pkey_get_details($key)['ec'];
        $pad = fn (string $bin) => str_pad($bin, 32, "\0", STR_PAD_LEFT);
        $b64 = fn (string $bin) => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');

        return [
            'publicKey' => $b64("\x04".$pad($ec['x']).$pad($ec['y'])),
            'privateKey' => $b64($pad($ec['d'])),
        ];
    }
}
