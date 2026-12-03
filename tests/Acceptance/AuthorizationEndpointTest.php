<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\Tests\Acceptance;

use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Model\IdToken;
use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Tests\Fixtures\FixtureFactory;
use League\Bundle\OAuth2ServerBundle\Event\AuthorizationRequestResolveEvent;
use League\Bundle\OAuth2ServerBundle\OAuth2Events;
use League\Bundle\OAuth2ServerBundle\Tests\TestHelper;

final class AuthorizationEndpointTest extends AbstractAcceptanceTestCase
{
    public function testSuccessfulCodeRequest(): void
    {
        $client = self::createClient();

        $client
            ->getContainer()
            ->get('event_dispatcher')
            ->addListener(OAuth2Events::AUTHORIZATION_REQUEST_RESOLVE, static function (AuthorizationRequestResolveEvent $event): void {
                $event->resolveAuthorization(AuthorizationRequestResolveEvent::AUTHORIZATION_APPROVED);
            })
        ;

        $client->loginUser($this->getUser());

        $client->request(
            'GET',
            '/authorize',
            [
                'client_id' => FixtureFactory::FIXTURE_CLIENT_OPENID_CONNECT,
                'response_type' => 'code',
                'state' => 'foobar',
                'scope' => 'openid',
                'nonce' => 'n0nc3',
            ]
        );

        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $redirectUri = $response->headers->get('Location');

        $this->assertStringStartsWith(FixtureFactory::FIXTURE_CLIENT_OPENID_CONNECT_REDIRECT_URI, $redirectUri);
        $query = [];
        parse_str(parse_url((string) $redirectUri, \PHP_URL_QUERY), $query);
        $this->assertArrayHasKey('code', $query);
        $payload = json_decode((string) TestHelper::decryptPayload($query['code']), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('nonce', $payload);
        $this->assertSame($payload['nonce'], 'n0nc3');
        $this->assertArrayHasKey('state', $query);
        $this->assertEquals('foobar', $query['state']);
    }

    public function testSuccessfulImplicitRequest(): void
    {
        $client = self::createClient();
        $client
            ->getContainer()
            ->get('event_dispatcher')
            ->addListener(OAuth2Events::AUTHORIZATION_REQUEST_RESOLVE, static function (AuthorizationRequestResolveEvent $event): void {
                $event->resolveAuthorization(AuthorizationRequestResolveEvent::AUTHORIZATION_APPROVED);
            });

        $client->loginUser($this->getUser());

        $client->request(
            'GET',
            '/authorize',
            [
                'client_id' => FixtureFactory::FIXTURE_CLIENT_OPENID_CONNECT,
                'response_type' => 'id_token token',
                'state' => 'foobar',
                'scope' => 'openid',
                'redirect_uri' => FixtureFactory::FIXTURE_CLIENT_OPENID_CONNECT_REDIRECT_URI,
                'nonce' => 'n0nc3',
            ]
        );

        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $redirectUri = $response->headers->get('Location');

        $this->assertStringStartsWith(FixtureFactory::FIXTURE_CLIENT_OPENID_CONNECT_REDIRECT_URI, $redirectUri);
        $fragment = [];
        parse_str(parse_url((string) $redirectUri, \PHP_URL_FRAGMENT), $fragment);
        $this->assertArrayHasKey('id_token', $fragment);
        $idToken = IdToken::fromString($fragment['id_token']);
        $this->assertSame('user', $idToken->getSubject());
        $this->assertSame(['client_openid_connect'], $idToken->getAudience());
        $this->assertSame('n0nc3', $idToken->getClaim('nonce'));
        $this->assertArrayHasKey('state', $fragment);
        $this->assertEquals('foobar', $fragment['state']);
        $this->assertArrayHasKey('access_token', $fragment);
        $this->assertArrayHasKey('token_type', $fragment);
        $this->assertEquals('Bearer', $fragment['token_type']);
        $this->assertArrayHasKey('expires_in', $fragment);
        $this->assertEqualsWithDelta(3600, $fragment['expires_in'], 1.0);
    }

    public function testPromptNoneWithUnauthenticatedUser(): void
    {
        $client = self::createClient();

        $client->request(
            'GET',
            '/authorize',
            [
                'client_id' => FixtureFactory::FIXTURE_CLIENT_OPENID_CONNECT,
                'response_type' => 'code',
                'state' => 'foobar',
                'scope' => 'openid',
                'nonce' => 'n0nc3',
                'prompt' => 'none',
            ]
        );

        $response = $client->getResponse();

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('application/json', $response->headers->get('Content-Type'));

        $jsonResponse = json_decode($response->getContent(), true);

        $this->assertSame('login_required', $jsonResponse['error']);
        $this->assertSame('The authorization server requires end-user authentication', $jsonResponse['error_description']);
    }

    public function testPromptLoginWithAuthenticatedUser(): void
    {
        $client = self::createClient();

        $client->loginUser($this->getUser());

        $client->request(
            'GET',
            '/authorize',
            [
                'client_id' => FixtureFactory::FIXTURE_CLIENT_OPENID_CONNECT,
                'response_type' => 'code',
                'state' => 'foobar',
                'scope' => 'openid',
                'nonce' => 'n0nc3',
                'prompt' => 'login',
            ]
        );

        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue($response->headers->has('Location'));
        $this->assertSame('http://localhost/login', $response->headers->get('Location'));
    }
}
