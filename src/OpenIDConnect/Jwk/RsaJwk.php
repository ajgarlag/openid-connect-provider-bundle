<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Jwk;

use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Utils\Base64Url;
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
            'e' => Base64Url::encode($keyDetails['rsa']['e']),
            'kty' => 'RSA',
            'n' => Base64Url::encode($keyDetails['rsa']['n']),
        ];
    }

    /**
     * @return array{e: non-empty-string, kty: 'RSA', n: non-empty-string}
     */
    public function toArray(): array
    {
        return $this->parameters;
    }
}
