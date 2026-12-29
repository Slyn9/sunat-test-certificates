<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Infrastructure;

/**
 * Locates openssl.cnf. On Windows, PHP needs its path in every OpenSSL call that
 * reads the configuration, not only when the key is created.
 *
 * @internal
 */
final class OpenSslConfig
{
    /** @return array{config?: string} */
    public static function options(): array
    {
        $configuredPath = getenv('OPENSSL_CONF');
        $candidates = array_filter([
            $configuredPath !== false ? $configuredPath : null,
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'openssl.cnf',
        ]);

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return ['config' => $candidate];
            }
        }

        return [];
    }
}
