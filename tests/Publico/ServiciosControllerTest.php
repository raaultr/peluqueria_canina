<?php

namespace App\Tests\Publico;

use App\Entity\Servicio;
use App\Entity\ServicioTarifa;
use App\Repository\ServicioRepository;
use App\Repository\ServicioTarifaRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ServiciosControllerTest extends WebTestCase
{
    public function testPublicCatalogShowsActiveServicesAndTheirSizeBasedRates(): void
    {
        $service = (new Servicio())
            ->setNombre('Baño y secado')
            ->setDescripcion('Baño completo con secado y cepillado.')
            ->setDuracionMins(60)
            ->setActivo(true)
            ->setCreatedAt(new \DateTimeImmutable());
        $serviceRows = [[0 => $service, 'requestCount' => 3]];
        $tariffs = [
            (new ServicioTarifa())->setServicio($service)->setTamano('Pequeño')->setPrecio('28.00'),
            (new ServicioTarifa())->setServicio($service)->setTamano('Mediano')->setPrecio('36.00'),
            (new ServicioTarifa())->setServicio($service)->setTamano('Grande')->setPrecio('46.00'),
        ];

        $servicioRepository = $this->createMock(ServicioRepository::class);
        $servicioRepository->expects(self::once())
            ->method('findActiveWithRequestCounts')
            ->willReturn($serviceRows);

        $tarifaRepository = $this->createMock(ServicioTarifaRepository::class);
        $tarifaRepository->expects(self::once())
            ->method('findBy')
            ->with(['servicio' => [$service]])
            ->willReturn($tariffs);

        $client = static::createClient();
        static::getContainer()->set(ServicioRepository::class, $servicioRepository);
        static::getContainer()->set(ServicioTarifaRepository::class, $tarifaRepository);
        $client->request('GET', '/servicios');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Servicios y tarifas profesionales');
        self::assertSelectorExists('nav.home-nav a[href="/servicios"][aria-current="page"]');
        self::assertSelectorCount(1, '.services-card');
        self::assertSelectorTextContains('.services-card h3', 'Baño y secado');
        self::assertSelectorTextContains('.services-card [data-service-price]', '28,00 €');
        self::assertSelectorExists('.services-card-price a[href^="/cliente/citas/nueva"]');
        self::assertSelectorTextContains('.services-rate-table', '46,00 €');
    }

    public function testPublicCatalogShowsAnEmptyStateWithoutLoadingRates(): void
    {
        $servicioRepository = $this->createMock(ServicioRepository::class);
        $servicioRepository->expects(self::once())
            ->method('findActiveWithRequestCounts')
            ->willReturn([]);

        $tarifaRepository = $this->createMock(ServicioTarifaRepository::class);
        $tarifaRepository->expects(self::never())->method('findBy');

        $client = static::createClient();
        static::getContainer()->set(ServicioRepository::class, $servicioRepository);
        static::getContainer()->set(ServicioTarifaRepository::class, $tarifaRepository);
        $client->request('GET', '/servicios');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.services-empty', 'No hay servicios disponibles en este momento.');
        self::assertSelectorNotExists('.services-rate-table');
    }
}
