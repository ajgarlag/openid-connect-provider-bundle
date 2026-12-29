<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class AjgarlagOpenIDConnectProviderExtension extends Extension implements PrependExtensionInterface
{
    public function getAlias(): string
    {
        return 'ajgarlag_openid_connect_provider';
    }

    public function prepend(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('league_oauth2_server', [
            'scopes' => [
                'available' => ['openid'],
            ],
        ]);
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.php');

        $config = $this->processConfiguration(new Configuration(), $configs);

        $this->configureDiscovery($container, $config['discovery']);
        $this->configureEndSession($container, $config['end_session']);
    }

    /**
     * @param mixed[] $config
     */
    private function configureDiscovery(ContainerBuilder $container, array $config): void
    {
        $container->getDefinition('ajgarlag.openid_connect_provider.listener.provider_metadata.core_required')
            ->replaceArgument(1, $config['authorization_endpoint_route'])
            ->replaceArgument(2, $config['token_endpoint_route'])
            ->replaceArgument(3, $config['jwks_endpoint_route'])
        ;

        $container->getDefinition('ajgarlag.openid_connect_provider.listener.provider_metadata.core_recommended')
            ->replaceArgument(2, array_values(array_unique(
                ['iss', 'sub', 'aud', 'exp', 'iat', 'azp', 'nonce', 'sid', ...$config['extra_supported_claims']]
            )))
            ->replaceArgument(3, $config['userinfo_endpoint_route'])
        ;

        $container->getDefinition('ajgarlag.openid_connect_provider.listener.provider_metadata.rp_initiated_logout')
            ->replaceArgument(1, $config['end_session_endpoint_route'])
        ;
    }

    /**
     * @param mixed[] $config
     */
    private function configureEndSession(ContainerBuilder $container, array $config): void
    {
        $container->getDefinition('ajgarlag.openid_connect_provider.controller.end_session')
            ->replaceArgument(8, $config['cancel_logout_default_path'])
        ;
    }
}
