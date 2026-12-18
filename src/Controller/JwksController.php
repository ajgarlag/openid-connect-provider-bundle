<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\Controller;

use Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Jwk\RsaJwk;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Kid\KidGeneratorInterface;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\CryptKeyInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

final readonly class JwksController
{
    private CryptKeyInterface $publicKey;

    public function __construct(
        CryptKeyInterface|string $publicKey,
        private KidGeneratorInterface $kidGenerator,
    ) {
        $this->publicKey = \is_string($publicKey) ? new CryptKey($publicKey) : $publicKey;
    }

    public function __invoke(): JsonResponse
    {
        $jwk = new RsaJwk($this->publicKey);

        return new JsonResponse(
            [
                'keys' => [[
                    'kid' => $this->kidGenerator->generate(),
                    ...$jwk->toArray(),
                ]],
            ],
            JsonResponse::HTTP_OK,
            [
                'Access-Control-Allow-Origin' => '*',
            ]
        );
    }
}
