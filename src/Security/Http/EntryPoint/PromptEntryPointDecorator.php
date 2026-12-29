<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\Security\Http\EntryPoint;

use League\OAuth2\Server\Exception\OAuthServerException;
use Symfony\Bridge\PsrHttpMessage\HttpFoundationFactoryInterface;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

final readonly class PromptEntryPointDecorator implements AuthenticationEntryPointInterface
{
    public function __construct(
        private AuthenticationEntryPointInterface $decoratedEntryPoint,
        private HttpMessageFactoryInterface $httpMessageFactory,
        private HttpFoundationFactoryInterface $httpFoundationFactory,
        private string $authorizationEndpointRoute,
    ) {
    }

    public function start(
        Request $request,
        ?AuthenticationException $authException = null,
    ): Response {
        if ($request->attributes->get('_route') !== $this->authorizationEndpointRoute) {
            return $this->decoratedEntryPoint->start($request, $authException);
        }

        $prompt = explode(' ', $request->query->getString('prompt'));

        if (\in_array('none', $prompt, true)) {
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

        return $this->decoratedEntryPoint->start($request, $authException);
    }
}
