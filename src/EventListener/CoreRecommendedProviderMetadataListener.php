<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\EventListener;

use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Event\ProviderMetadataResolveEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class CoreRecommendedProviderMetadataListener
{
    /**
     * @param list<non-empty-string> $supportedScopes
     * @param list<non-empty-string> $supportedClaims
     */
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private array $supportedScopes,
        private array $supportedClaims,
        private ?string $userInfoEndpointRoute,
    ) {
    }

    public function onProviderMetadataResolve(ProviderMetadataResolveEvent $event): void
    {
        $metadata = $event->getMetadata();

        $metadata['scopes_supported'] = $this->supportedScopes;
        $metadata['claims_supported'] = $this->supportedClaims;
        if (null !== $this->userInfoEndpointRoute) {
            $metadata['userinfo_endpoint'] = $this->urlGenerator->generate($this->userInfoEndpointRoute, [], UrlGeneratorInterface::ABSOLUTE_URL);
        }

        $event->setMetadata($metadata);
    }
}
