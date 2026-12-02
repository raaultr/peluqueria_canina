<?php

namespace App\Tests\Admin;

use App\Entity\Servicio;
use App\Entity\User;
use App\Repository\CitaRepository;
use App\Repository\MascotaRepository;
use App\Repository\PagoRepository;
use App\Repository\ServicioRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

final class DashboardControllerTest extends WebTestCase
{
    public function testDashboardShowsBusinessSummaryAndPopularServices(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $user = (new User())
            ->setEmail('admin@paws.test')
            ->setNombre('Admin')
            ->setApellido('PAWS')
            ->setPassword('test-password')
            ->setRoles(['ROLE_ADMIN']);

        $userProvider = $this->createStub(UserProviderInterface::class);
        $userProvider->method('refreshUser')
            ->willReturnCallback(static fn (UserInterface $user): UserInterface => $user);
        $userProvider->method('supportsClass')->willReturn(true);
        $container->set('security.user.provider.concrete.app_user_provider', $userProvider);

        $firstService = (new Servicio())
            ->setNombre('Baño y secado')
            ->setDuracionMins(60)
            ->setActivo(true)
            ->setCreatedAt(new \DateTimeImmutable());
        $mostRequestedService = (new Servicio())
            ->setNombre('Corte de raza')
            ->setDuracionMins(75)
            ->setActivo(true)
            ->setCreatedAt(new \DateTimeImmutable());

        $citaRepository = $this->createStub(CitaRepository::class);
        $citaRepository->method('countBetween')->willReturn(3);
        $citaRepository->method('findUpcomingForDashboard')->willReturn([]);

        $mascotaRepository = $this->createStub(MascotaRepository::class);
        $mascotaRepository->method('count')->willReturn(12);
        $mascotaRepository->method('getSizeDistribution')->willReturn([
            ['tamano' => 'Pequeño', 'mascotaCount' => 4],
            ['tamano' => 'Mediano', 'mascotaCount' => 5],
            ['tamano' => 'Grande', 'mascotaCount' => 3],
        ]);

        $pagoRepository = $this->createStub(PagoRepository::class);
        $pagoRepository->method('sumCompletedBetween')->willReturn('125.00');
        $pagoRepository->method('findCompletedBetween')->willReturn([]);

        $servicioRepository = $this->createStub(ServicioRepository::class);
        $servicioRepository->method('findActiveWithRequestCounts')->willReturn([
            [0 => $firstService, 'requestCount' => 2],
            [0 => $mostRequestedService, 'requestCount' => 8],
        ]);

        $container->set(CitaRepository::class, $citaRepository);
        $container->set(MascotaRepository::class, $mascotaRepository);
        $container->set(PagoRepository::class, $pagoRepository);
        $container->set(ServicioRepository::class, $servicioRepository);
        $client->loginUser($user);

        $client->request('GET', '/admin');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Panel de control');
        self::assertSelectorTextContains('main', '3');
        self::assertSelectorTextContains('main', '12');
        self::assertSelectorTextContains('main', '125,00 €');
        self::assertSelectorTextContains('main', 'No hay citas próximas');
        self::assertSelectorCount(7, 'section[aria-labelledby="ingresos-title"] .grid-cols-7 > div');

        $popularServiceNames = $client->getCrawler()
            ->filter('section[aria-labelledby="servicios-populares-title"] .divide-y > div p.truncate')
            ->each(static fn ($node): string => trim($node->text()));
        self::assertSame(
            ['Corte de raza', 'Baño y secado'],
            $popularServiceNames,
            'Popular services should be ordered by request count.',
        );
    }
}
