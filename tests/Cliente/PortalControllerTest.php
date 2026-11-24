<?php

namespace App\Tests\Cliente;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PortalControllerTest extends WebTestCase
{
    public function testCustomerPagesRequireAuthentication(): void
    {
        $client = static::createClient();

        foreach (['/cliente/perfil', '/cliente/citas', '/cliente/citas/nueva', '/cliente/mascotas'] as $path) {
            $client->request('GET', $path);

            self::assertResponseRedirects('/login');
        }
    }

}
