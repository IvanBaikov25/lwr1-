<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findActiveUsersWithPaidOrders(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $qb = $this->createQueryBuilder('u')
            ->select('u.id as userId', 'u.email as userEmail')
            ->addSelect('COUNT(o.id) as totalOrders')
            ->addSelect('SUM(o.amount) as totalAmount')
            ->addSelect('AVG(o.amount) as avgAmount')
            ->innerJoin('u.orders', 'o')
            ->where('u.isActive = :isActive')
            ->andWhere('o.status = :status')
            ->andWhere('o.createdAt >= :from')
            ->andWhere('o.createdAt <= :to')
            ->groupBy('u.id', 'u.email')
            ->having('SUM(o.amount) > :minAmount')
            ->orderBy('totalAmount', 'DESC')
            ->setParameter('isActive', true)
            ->setParameter('status', 'paid')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->setParameter('minAmount', 1000);

        return $qb->getQuery()->getResult();
    }
}