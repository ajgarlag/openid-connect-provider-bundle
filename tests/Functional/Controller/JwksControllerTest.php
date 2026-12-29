<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\Tests\Functional\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class JwksControllerTest extends WebTestCase
{
    public function testJwksResponse(): void
    {
        $client = self::createClient();
        $client->request('GET', '/jwks');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Access-Control-Allow-Origin', '*');
        $this->assertResponseFormatSame('json');

        $response = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        $this->assertCount(1, $response['keys']);
        $this->assertSame('RSA', $response['keys'][0]['kty']);
        $this->assertSame('AQAB', $response['keys'][0]['e']);
        $this->assertSame(
            'QSM-TymLfZE6gATMtPe3Jf3wgnVAcOOd3VlPYPKdh1o',
            $response['keys'][0]['kid']
        );
    }
}
