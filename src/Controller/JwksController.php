<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\Controller;

use Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Jwk\RsaJwk;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Kid\KidGeneratorInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

final readonly class JwksController
{
    public function __construct(
        private RsaJwk $jwk,
        private KidGeneratorInterface $kidGenerator,
    ) {
    }

    public function __invoke(): JsonResponse
    {
        return new JsonResponse(
            [
                'keys' => [[
                    'kid' => $this->kidGenerator->generate(),
                    ...$this->jwk->toArray(),
                ]],
            ],
            JsonResponse::HTTP_OK,
            [
                'Access-Control-Allow-Origin' => '*',
            ]
        );
    }
}
