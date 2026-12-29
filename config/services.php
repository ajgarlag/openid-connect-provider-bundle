<?php

declare(strict_types=1);

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Command\SaveRelyingPartyCommand;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Command\ShowRelyingPartyCommand;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Controller\DiscoveryController;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Controller\EndSessionController;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Controller\JwksController;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\EventListener\PostLogoutRedirectListener;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Logout\CachePostLogoutRedirectUriStorage;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Logout\PostLogoutRedirectUriStorageInterface;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Manager\RelyingPartyManagerInterface;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\OAuth2\IdTokenGrant;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\IdTokenResponse;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Jwk\RsaJwk;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Kid\KidGeneratorInterface;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Kid\KidJwkThumbprintGenerator;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Repository\IdentityProvider;
use League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface;
use OpenIDConnectServer\ClaimExtractor;
use OpenIDConnectServer\Repositories\IdentityProviderInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Security\Http\Event\LogoutEvent;

return static function (ContainerConfigurator $container): void {
    $container->services()

        ->set('ajgarlag.openid_connect_provider.repository.identity_provider', IdentityProvider::class)
            ->args([
                service('event_dispatcher'),
            ])
        ->alias(IdentityProviderInterface::class, 'ajgarlag.openid_connect_provider.repository.identity_provider')
        ->alias(IdentityProvider::class, 'ajgarlag.openid_connect_provider.repository.identity_provider')

        ->set('ajgarlag.openid_connect_provider.openid_connect.claim_extractor', ClaimExtractor::class)

        ->set('ajgarlag.openid_connect_provider.openid_connect.response', IdTokenResponse::class)
            ->args([
                service('ajgarlag.openid_connect_provider.repository.identity_provider'),
                service('ajgarlag.openid_connect_provider.openid_connect.claim_extractor'),
                service('ajgarlag.openid_connect_provider.kid_generator'),
                service('event_dispatcher'),
                service('request_stack'),
            ])
        ->alias(IdTokenResponse::class, 'ajgarlag.openid_connect_provider.openid_connect.response')

        ->set('ajgarlag.openid_connect_provider.grant.id_token', IdTokenGrant::class)
            ->args([
                service('ajgarlag.openid_connect_provider.openid_connect.response'),
                null,
            ])
        ->alias(IdTokenGrant::class, 'ajgarlag.openid_connect_provider.grant.id_token')

         ->set('ajgarlag.openid_connect_provider.listener.post_logout_redirect', PostLogoutRedirectListener::class)
            ->args([
                service(PostLogoutRedirectUriStorageInterface::class),
                service('security.helper'),
            ])
            ->tag('kernel.event_listener', ['event' => LogoutEvent::class, 'method' => 'onLogout'])
        ->alias(PostLogoutRedirectListener::class, 'ajgarlag.openid_connect_provider.listener.post_logout_redirect')

        ->set('ajgarlag.openid_connect_provider.command.show_relying_party', ShowRelyingPartyCommand::class)
            ->args([
                service(ClientManagerInterface::class),
                service(RelyingPartyManagerInterface::class),
            ])
            ->tag('console.command', ['command' => 'ajgarlag:openid-connect-provider:show-relying-party'])
        ->alias(ShowRelyingPartyCommand::class, 'ajgarlag.openid_connect_provider.command.show_relying_party')

        ->set('ajgarlag.openid_connect_provider.command.save_relying_party', SaveRelyingPartyCommand::class)
            ->args([
                service(ClientManagerInterface::class),
                service(RelyingPartyManagerInterface::class),
            ])
            ->tag('console.command', ['command' => 'ajgarlag:openid-connect-provider:save-relying-party'])
        ->alias(SaveRelyingPartyCommand::class, 'ajgarlag.openid_connect_provider.command.save_relying_party')

        ->set('ajgarlag.openid_connect_provider.controller.discovery', DiscoveryController::class)
            ->args([
                service('league.oauth2_server.authorization_server'),
                service('router'),
                null,
                null,
                null,
                null,
            ])
            ->tag('controller.service_arguments')
        ->alias(DiscoveryController::class, 'ajgarlag.openid_connect_provider.controller.discovery')

        ->set('ajgarlag.openid_connect_provider.controller.end_session', EndSessionController::class)
            ->args([
                service('security.logout_url_generator'),
                service(ClientManagerInterface::class),
                service(RelyingPartyManagerInterface::class),
                null,
                service(PostLogoutRedirectUriStorageInterface::class),
                service('security.helper'),
                service('twig'),
                service('security.http_utils'),
                null,
            ])
            ->tag('controller.service_arguments')
        ->alias(EndSessionController::class, 'ajgarlag.openid_connect_provider.controller.end_session')

        ->set('ajgarlag.openid_connect_provider.controller.jwks', JwksController::class)
            ->args([
                service('ajgarlag.openid_connect_provider.rsa_jwk'),
                service('ajgarlag.openid_connect_provider.kid_generator'),
            ])
            ->tag('controller.service_arguments')
        ->alias(JwksController::class, 'ajgarlag.openid_connect_provider.controller.jwks')

        ->set('ajgarlag.openid_connect_provider.logout.post_logout_redirect_storage.cache', CachePostLogoutRedirectUriStorage::class)
            ->args([
                service('cache.app'),
                60,
            ])
        ->alias(CachePostLogoutRedirectUriStorage::class, 'ajgarlag.openid_connect_provider.logout.post_logout_redirect_storage.cache')
        ->alias(PostLogoutRedirectUriStorageInterface::class, 'ajgarlag.openid_connect_provider.logout.post_logout_redirect_storage.cache')

        ->set('ajgarlag.openid_connect_provider.rsa_jwk', RsaJwk::class)
            ->args([
                null,
            ])
        ->alias(RsaJwk::class, 'ajgarlag.openid_connect_provider.rsa_jwk')

        ->set('ajgarlag.openid_connect_provider.kid_generator', KidJwkThumbprintGenerator::class)
            ->args([
                service('ajgarlag.openid_connect_provider.rsa_jwk'),
            ])
        ->alias(KidJwkThumbprintGenerator::class, 'ajgarlag.openid_connect_provider.kid_generator')
        ->alias(KidGeneratorInterface::class, 'ajgarlag.openid_connect_provider.kid_generator')
    ;
};
