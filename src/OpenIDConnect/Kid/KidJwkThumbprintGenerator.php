<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Kid;

use Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Jwk\RsaJwk;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Utils\Base64Url;

final class KidJwkThumbprintGenerator implements KidGeneratorInterface
{
    /**
     * @var non-empty-string
     */
    private string $kid;

    public function __construct(
        private readonly RsaJwk $jwk,
    ) {
    }

    public function generate(): string
    {
        if (isset($this->kid)) {
            return $this->kid;
        }

        $canonicalJwk = json_encode($this->jwk->toArray(), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);

        return $this->kid = Base64Url::encode(hash('sha256', $canonicalJwk, true));
    }
}
