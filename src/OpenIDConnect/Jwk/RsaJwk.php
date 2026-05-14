<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Jwk;

use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\CryptKeyInterface;

final readonly class RsaJwk
{
    /**
     * @var array{e: non-empty-string, kty: 'RSA', n: non-empty-string}
     */
    private array $parameters;

    public function __construct(string|CryptKeyInterface $key)
    {
        if (\is_string($key)) {
            $key = new CryptKey($key);
        }

        $openSslKey = openssl_pkey_get_public($key->getKeyContents());
        if (false === $openSslKey) {
            throw new \UnexpectedValueException('Cannot get public key');
        }

        $keyDetails = openssl_pkey_get_details($openSslKey);
        if (
            false === $keyDetails
            || \OPENSSL_KEYTYPE_RSA !== $keyDetails['type']
            || !isset($keyDetails['rsa']['e'], $keyDetails['rsa']['n'])
            || !\is_string($keyDetails['rsa']['e'])
            || !\is_string($keyDetails['rsa']['n'])
            || '' === $keyDetails['rsa']['e']
            || '' === $keyDetails['rsa']['n']
        ) {
            throw new \UnexpectedValueException('Cannot get RSA public key details');
        }

        $this->parameters = [
            'e' => self::base64UrlEncode($keyDetails['rsa']['e']),
            'kty' => 'RSA',
            'n' => self::base64UrlEncode($keyDetails['rsa']['n']),
        ];
    }

    /**
     * @return array{e: non-empty-string, kty: 'RSA', n: non-empty-string}
     */
    public function toArray(): array
    {
        return $this->parameters;
    }

    /**
     * @return non-empty-string
     */
    public function getThumbprint(): string
    {
        $canonicalJwk = json_encode($this->parameters, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);

        return self::base64UrlEncode(hash('sha256', $canonicalJwk, true));
    }

    /**
     * @return non-empty-string
     */
    private static function base64UrlEncode(string $value): string
    {
        $encoded = rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        if ('' === $encoded) {
            throw new \UnexpectedValueException('Cannot encode an empty value');
        }

        return $encoded;
    }
}
