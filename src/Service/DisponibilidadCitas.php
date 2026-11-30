<?php

namespace App\Service;

use App\Entity\Cita;
use App\Repository\CitaRepository;
use Symfony\Component\Lock\LockFactory;

final class DisponibilidadCitas
{
    public function __construct(
        private readonly CitaRepository $citaRepository,
        private readonly LockFactory $lockFactory,
    ) {
    }

    public function hayConflicto(\DateTimeInterface $inicio, \DateTimeInterface $fin, ?Cita $excluding = null): bool
    {
        return $this->citaRepository->findConflictingAppointment($inicio, $fin, $excluding) !== null;
    }

    /** @return Cita[] */
    public function obtenerCitasOcupadasDelDia(\DateTimeImmutable $dia): array
    {
        return $this->citaRepository->findBusyAppointmentsForDay($dia);
    }

    public function ejecutarConBloqueo(callable $operacion): mixed
    {
        $lock = $this->lockFactory->createLock('paws_reserva_cita', 30);
        $lock->acquire(true);

        try {
            return $operacion();
        } finally {
            $lock->release();
        }
    }
}
