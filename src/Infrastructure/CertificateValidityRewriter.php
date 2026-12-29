<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Infrastructure;

use DateTimeImmutable;
use DateTimeZone;
use OpenSSLAsymmetricKey;
use Slyn9\SunatTestCertificates\Exceptions\CertificateGenerationException;

/**
 * Sets the exact validity period of a self-signed certificate and signs it again.
 *
 * openssl_csr_sign() only accepts a number of days counted from now, so the dates
 * are replaced in the DER structure (RFC 5280, section 4.1).
 *
 * @internal
 */
final class CertificateValidityRewriter
{
    private const SEQUENCE = 0x30;
    private const BIT_STRING = 0x03;
    private const UTC_TIME = 0x17;
    private const GENERALIZED_TIME = 0x18;
    private const VERSION = 0xA0;

    /** The certificate must be signed with SHA-256, because its algorithm identifier is kept. */
    public function rewrite(
        string $certificatePem,
        DateTimeImmutable $validFrom,
        DateTimeImmutable $validUntil,
        OpenSSLAsymmetricKey $privateKey,
    ): string {
        $base64 = preg_replace('/-----[^-]+-----|\s+/', '', $certificatePem);
        $der = base64_decode((string) $base64, true);
        if ($der === false) {
            throw new CertificateGenerationException('No se pudo leer el certificado para ajustar su vigencia.');
        }

        $certificate = $this->children($der);
        if (count($certificate) !== 3) {
            throw new CertificateGenerationException('La estructura del certificado no es la esperada.');
        }

        // tbsCertificate: [version], serialNumber, signature, issuer, validity, subject...
        $fields = $this->children($certificate[0]);
        $validityIndex = isset($fields[0]) && ord($fields[0][0]) === self::VERSION ? 4 : 3;
        if (!isset($fields[$validityIndex])) {
            throw new CertificateGenerationException('La estructura del certificado no es la esperada.');
        }

        $fields[$validityIndex] = $this->element(self::SEQUENCE, $this->time($validFrom) . $this->time($validUntil));
        $tbsCertificate = $this->element(self::SEQUENCE, implode('', $fields));

        $signature = '';
        if (!openssl_sign($tbsCertificate, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new CertificateGenerationException('No se pudo firmar el certificado autofirmado.');
        }

        $rewritten = $this->element(
            self::SEQUENCE,
            $tbsCertificate . $certificate[1] . $this->element(self::BIT_STRING, "\0" . $signature),
        );

        return "-----BEGIN CERTIFICATE-----\n"
            . chunk_split(base64_encode($rewritten), 64, "\n")
            . "-----END CERTIFICATE-----\n";
    }

    private function time(DateTimeImmutable $date): string
    {
        $utc = $date->setTimezone(new DateTimeZone('UTC'));
        $year = (int) $utc->format('Y');

        // RFC 5280: UTCTime through 2049, GeneralizedTime from 2050 onwards.
        return $year >= 1950 && $year < 2050
            ? $this->element(self::UTC_TIME, $utc->format('ymdHis') . 'Z')
            : $this->element(self::GENERALIZED_TIME, $utc->format('YmdHis') . 'Z');
    }

    private function element(int $tag, string $content): string
    {
        $length = strlen($content);
        if ($length < 0x80) {
            return chr($tag) . chr($length) . $content;
        }

        $bytes = ltrim(pack('N', $length), "\0");

        return chr($tag) . chr(0x80 | strlen($bytes)) . $bytes . $content;
    }

    /**
     * Splits a constructed DER element into its direct children, header included.
     *
     * @return list<string>
     */
    private function children(string $element): array
    {
        [$offset, $end] = $this->contentBounds($element, 0);

        $children = [];
        while ($offset < $end) {
            [, $childEnd] = $this->contentBounds($element, $offset);
            $children[] = substr($element, $offset, $childEnd - $offset);
            $offset = $childEnd;
        }

        return $children;
    }

    /** @return array{int, int} Start and end offsets of the content of the element at $offset. */
    private function contentBounds(string $der, int $offset): array
    {
        $length = ord($der[$offset + 1] ?? "\0");
        $start = $offset + 2;

        if ($length >= 0x80) {
            $lengthBytes = $length & 0x7F;
            $length = (int) hexdec(bin2hex(substr($der, $start, $lengthBytes)));
            $start += $lengthBytes;
        }

        if ($start + $length > strlen($der)) {
            throw new CertificateGenerationException('La estructura del certificado no es la esperada.');
        }

        return [$start, $start + $length];
    }
}
