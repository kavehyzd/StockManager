<?php

namespace App\Repository;

use App\Entity\Warehouse;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Warehouse>
 */
class WarehouseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Warehouse::class);
    }

    //    /**
    //     * @return Warehouse[] Returns an array of Warehouse objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('w')
    //            ->andWhere('w.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('w.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Warehouse
    //    {
    //        return $this->createQueryBuilder('w')
    //            ->andWhere('w.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * دریافت موجودی هر انبار به تفکیک کالاها
     */
    public function getInventoryByWarehouse(int $warehouseId): array
    {
        return $this->createQueryBuilder('w')
            ->select('p.id as productId', 'p.name as productName', 'p.barcode', 'p.sepidarId', 'SUM(c.quantity) as totalQuantity')
            ->join('w.counters', 'c')
            ->join('c.product', 'p')
            ->where('w.id = :warehouseId')
            ->setParameter('warehouseId', $warehouseId)
            ->groupBy('p.id', 'p.name', 'p.barcode', 'p.sepidarId')
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
