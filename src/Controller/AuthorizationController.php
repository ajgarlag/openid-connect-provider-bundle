<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\Controller;

use League\Bundle\OAuth2ServerBundle\Controller\AuthorizationController as LeagueAuthorizationController;
use League\OAuth2\Server\Exception\OAuthServerException;
use Symfony\Bridge\PsrHttpMessage\HttpFoundationFactoryInterface;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

final readonly class AuthorizationController
{
    /**
     * @param ServiceLocator<AuthenticationEntryPointInterface> $entryPoints
     */
    public function __construct(
        private LeagueAuthorizationController $decoratedAuthorizationController,
        private Security $security,
        private ServiceLocator $entryPoints,
        private HttpMessageFactoryInterface $httpMessageFactory,
        private HttpFoundationFactoryInterface $httpFoundationFactory,
    ) {
    }

    public function indexAction(Request $request): Response
    {
        $prompt = explode(' ', $request->query->getString('prompt'));

        if (\in_array('login', $prompt, true) && null !== $this->security->getUser()) {
            $this->security->logout(validateCsrfToken: false);

            return $this->redirectToEntryPoint($request);
        }

        return $this->decoratedAuthorizationController->indexAction($request);
    }

    private function redirectToEntryPoint(Request $request): Response
    {
        if (null === $entryPointId = $this->security->getFirewallConfig($request)?->getEntryPoint()) {
            $oauthException = new OAuthServerException(
                'The authorization server requires end-user authentication',
                9,
                'login_required',
                401,
            );

            return $this->httpFoundationFactory->createResponse(
                $oauthException->generateHttpResponse(
                    $this->httpMessageFactory->createResponse(new Response())
                )
            );
        }

        if (!$this->entryPoints->has($entryPointId)) {
            $oauthException = new OAuthServerException(
                'The authorization server requires end-user authentication',
                9,
                'login_required',
                401,
            );

            return $this->httpFoundationFactory->createResponse(
                $oauthException->generateHttpResponse(
                    $this->httpMessageFactory->createResponse(new Response())
                )
            );
        }

        $entryPoint = $this->entryPoints->get($entryPointId);

        return $entryPoint->start($request);
    }
}
