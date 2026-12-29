<?php

declare(strict_types=1);

namespace Slyn9\SunatTestCertificates\Configuration;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class CertificateConfig
{
    private function __construct(
        public string $ruc,
        public string $legalName,
        public string $commonName,
        public DateTimeImmutable $validFrom,
        public DateTimeImmutable $validUntil,
        public KeyType $keyType,
        public int $keySize,
        public string $password,
    ) {
    }

    public static function builder(): CertificateConfigBuilder
    {
        return new CertificateConfigBuilder();
    }

    public static function fromValues(
        string $ruc,
        string $legalName,
        string $commonName,
        DateTimeImmutable $validFrom,
        DateTimeImmutable $validUntil,
        KeyType $keyType,
        int $keySize,
        string $password,
    ): self {
        if (!preg_match('/^\d{11}$/', $ruc)) {
            throw new InvalidArgumentException('El RUC debe contener exactamente 11 dígitos.');
        }

        if ($legalName === '' || $commonName === '') {
            throw new InvalidArgumentException('La razón social y el nombre común son obligatorios.');
        }

        if ($validUntil <= $validFrom) {
            throw new InvalidArgumentException('La fecha de vencimiento debe ser posterior al inicio.');
        }

        if ($keyType === KeyType::RSA && $keySize < 2048) {
            throw new InvalidArgumentException('Las claves RSA deben tener al menos 2048 bits.');
        }

        if (trim($password) === '') {
            throw new InvalidArgumentException('La contraseña de la clave privada es obligatoria.');
        }

        return new self($ruc, $legalName, $commonName, $validFrom, $validUntil, $keyType, $keySize, $password);
    }
}

final class CertificateConfigBuilder
{
    private ?string $ruc = null;
    private ?string $legalName = null;
    private ?string $commonName = null;
    private ?DateTimeImmutable $validFrom = null;
    private ?DateTimeImmutable $validUntil = null;
    private KeyType $keyType = KeyType::RSA;
    private int $keySize = 2048;
    private ?string $password = null;

    public function ruc(string $ruc): self { $this->ruc = $ruc; return $this; }
    public function legalName(string $legalName): self { $this->legalName = $legalName; return $this; }
    public function commonName(string $commonName): self { $this->commonName = $commonName; return $this; }
    public function validFrom(DateTimeImmutable $validFrom): self { $this->validFrom = $validFrom; return $this; }
    public function validUntil(DateTimeImmutable $validUntil): self { $this->validUntil = $validUntil; return $this; }
    public function keyType(KeyType $keyType): self { $this->keyType = $keyType; return $this; }
    public function keySize(int $keySize): self { $this->keySize = $keySize; return $this; }
    public function password(string $password): self { $this->password = $password; return $this; }

    public function build(): CertificateConfig
    {
        return CertificateConfig::fromValues(
            $this->ruc ?? throw new InvalidArgumentException('El RUC es obligatorio.'),
            $this->legalName ?? throw new InvalidArgumentException('La razón social es obligatoria.'),
            $this->commonName ?? throw new InvalidArgumentException('El nombre común es obligatorio.'),
            $this->validFrom ?? new DateTimeImmutable(),
            $this->validUntil ?? new DateTimeImmutable('+1 year'),
            $this->keyType,
            $this->keySize,
            $this->password ?? throw new InvalidArgumentException('La contraseña es obligatoria.'),
        );
    }
}
