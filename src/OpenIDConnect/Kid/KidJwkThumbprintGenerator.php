<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Kid;

use Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Jwk\RsaJwk;
use League\OAuth2\Server\CryptKeyInterface;

final readonly class KidJwkThumbprintGenerator implements KidGeneratorInterface
{
    private RsaJwk $jwk;

    public function __construct(string|CryptKeyInterface $key)
    {
        $this->jwk = new RsaJwk($key);
    }

    public function generate(): string
    {
        return $this->jwk->getThumbprint();
    }
}
