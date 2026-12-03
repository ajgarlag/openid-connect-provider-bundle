<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\DependencyInjection\Compiler;

use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Security\Http\EntryPoint\PromptEntryPointDecorator;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

final class PromptCompilerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $firewalls = $container->getParameter('security.firewalls');
        if (!is_iterable($firewalls)) {
            return;
        }

        $authorizationEndpointRoute = $container->getDefinition('ajgarlag.openid_connect_provider.listener.provider_metadata.core_required')->getArgument(1);
        $decoratorsMap = [];

        foreach ($firewalls as $firewallName) {
            $configId = \sprintf('security.firewall.map.config.%s', $firewallName);
            $exceptionListenerId = \sprintf('security.exception_listener.%s', $firewallName);

            if (
                !$container->hasDefinition($configId)
                || !$container->hasDefinition($exceptionListenerId)
            ) {
                continue;
            }

            $config = $container->getDefinition($configId);
            $entryPointId = $config->getArgument(7);

            if (null === $entryPointId) {
                continue;
            }

            if ($entryPointId instanceof Reference) {
                $entryPointId = (string) $entryPointId;
            }

            if (!\is_string($entryPointId) || '' === $entryPointId) {
                continue;
            }

            $decoratorId = \sprintf(
                'ajgarlag.openid_connect_provider.entry_point_decorator.prompt.%s',
                $firewallName,
            );

            $container->setDefinition(
                $decoratorId,
                new Definition(PromptEntryPointDecorator::class, [
                    new Reference($entryPointId),
                    new Reference('league.oauth2_server.factory.psr_http'),
                    new Reference('league.oauth2_server.factory.http_foundation'),
                    $authorizationEndpointRoute,
                ]),
            );

            $config->replaceArgument(7, $decoratorId);

            $container
                ->getDefinition($exceptionListenerId)
                ->replaceArgument(4, new Reference($decoratorId));

            $decoratorsMap[$decoratorId] = new Reference($decoratorId);
        }

        $locator = ServiceLocatorTagPass::register($container, $decoratorsMap);

        $container
            ->getDefinition('ajgarlag.openid_connect_provider.controller.authorization')
            ->setArgument('$entryPoints', $locator)
        ;
    }

    public static function getPriority(): int
    {
        return -1;
    }
}
