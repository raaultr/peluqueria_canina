<?php

namespace App\Tests\Service;

use App\Entity\Cita;
use App\Repository\CitaRepository;
use App\Service\DisponibilidadCitas;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DisponibilidadCitasTest extends KernelTestCase
{
    public function testReportsWhenAnActiveAppointmentOverlapsTheRequestedInterval(): void
    {
        static::bootKernel();
        $inicio = new \DateTimeImmutable('2026-12-01 10:00');
        $fin = new \DateTimeImmutable('2026-12-01 11:00');
        $citaExistente = new Cita();
        $citaExcluida = new Cita();

        $repository = $this->createMock(CitaRepository::class);
        $repository->expects(self::once())
            ->method('findConflictingAppointment')
            ->with($inicio, $fin, $citaExcluida)
            ->willReturn($citaExistente);
        static::getContainer()->set(CitaRepository::class, $repository);

        $disponibilidad = static::getContainer()->get(DisponibilidadCitas::class);

        self::assertTrue($disponibilidad->hayConflicto($inicio, $fin, $citaExcluida));
    }

    public function testReportsWhenTheRequestedIntervalIsFree(): void
    {
        static::bootKernel();
        $inicio = new \DateTimeImmutable('2026-12-01 10:00');
        $fin = new \DateTimeImmutable('2026-12-01 11:00');

        $repository = $this->createMock(CitaRepository::class);
        $repository->expects(self::once())
            ->method('findConflictingAppointment')
            ->with($inicio, $fin, null)
            ->willReturn(null);
        static::getContainer()->set(CitaRepository::class, $repository);

        $disponibilidad = static::getContainer()->get(DisponibilidadCitas::class);

        self::assertFalse($disponibilidad->hayConflicto($inicio, $fin));
    }

    public function testExecutesAppointmentOperationsUnderTheConfiguredLock(): void
    {
        static::bootKernel();
        static::getContainer()->set(CitaRepository::class, $this->createStub(CitaRepository::class));

        $disponibilidad = static::getContainer()->get(DisponibilidadCitas::class);

        self::assertSame('executed', $disponibilidad->ejecutarConBloqueo(static fn (): string => 'executed'));
    }
}
