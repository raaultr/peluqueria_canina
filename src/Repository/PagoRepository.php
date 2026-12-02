<?php

namespace App\Repository;

use App\Entity\Pago;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pago>
 */
class PagoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pago::class);
    }

    public function sumCompletedBetween(\DateTimeInterface $start, \DateTimeInterface $end): string
    {
        $total = $this->createQueryBuilder('pago')
            ->select('SUM(pago.importe)')
            ->andWhere('pago.estado = :completed')
            ->andWhere('pago.createdAt >= :start')
            ->andWhere('pago.createdAt < :end')
            ->setParameter('completed', 'Completado')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();

        return (string) ($total ?? '0.00');
    }

    /** @return Pago[] */
    public function findCompletedBetween(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('pago')
            ->andWhere('pago.estado = :completed')
            ->andWhere('pago.createdAt >= :start')
            ->andWhere('pago.createdAt < :end')
            ->setParameter('completed', 'Completado')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('pago.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

//    /**
//     * @return Pago[] Returns an array of Pago objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('p.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Pago
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
