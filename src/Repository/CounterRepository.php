<?php

namespace App\Repository;

use App\Entity\Counter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Counter>
 */
class CounterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Counter::class);
    }

    //    /**
    //     * @return Counter[] Returns an array of Counter objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Counter
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * دریافت شمارش‌های یک محصول
     */
    public function findByProduct(int $productId): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.product = :productId')
            ->setParameter('productId', $productId)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * محاسبه مجموع موجودی یک محصول در تمام انبارها
     */
    public function getTotalQuantityByProduct(int $productId): int
    {
        $result = $this->createQueryBuilder('c')
            ->select('SUM(c.quantity) as total')
            ->where('c.product = :productId')
            ->setParameter('productId', $productId)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) ($result ?? 0);
    }

    /**
     * مجموع کالاهای شمارش شده هر انبار
     */
    public function getTotalCountedProductsByWarehouse(): array
    {
        return $this->createQueryBuilder('c')
            ->select('w.id, w.name, w.code, SUM(c.quantity) as total')
            ->join('c.warehouse', 'w')
            ->groupBy('w.id', 'w.name', 'w.code')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * لیست کاربران و مجموع تعداد شمارش‌هایشان
     */
    public function getUserCounts(): array
    {
        return $this->createQueryBuilder('c')
            ->select('u.id, u.username, u.firstName, u.lastName, SUM(c.quantity) as totalQuantity')
            ->join('c.user', 'u')
            ->groupBy('u.id', 'u.username', 'u.firstName', 'u.lastName')
            ->orderBy('totalQuantity', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * گزارش خلاصه کارکرد یک کاربر
     */
    public function getUserWorkSummary(int $userId): array
    {
        $totalQuantity = (int) $this->createQueryBuilder('c')
            ->select('SUM(c.quantity)')
            ->where('c.user = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        $totalProducts = (int) $this->createQueryBuilder('c')
            ->select('COUNT(DISTINCT c.product)')
            ->where('c.user = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        $totalCounts = (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.user = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        $conn = $this->getEntityManager()->getConnection();
        $tableName = $this->getEntityManager()->getClassMetadata(Counter::class)->getTableName();
        $userColumn = $this->getEntityManager()->getClassMetadata(Counter::class)->getAssociationMapping('user')['joinColumns'][0]['name'] ?? 'user_id';
        
        $firstCount = $conn->executeQuery(
            "SELECT MIN(created_at) as first_count FROM {$tableName} WHERE {$userColumn} = ?",
            [$userId]
        )->fetchAssociative();
        
        $lastCount = $conn->executeQuery(
            "SELECT MAX(created_at) as last_count FROM {$tableName} WHERE {$userColumn} = ?",
            [$userId]
        )->fetchAssociative();

        return [
            'totalQuantity' => $totalQuantity,
            'totalProducts' => $totalProducts,
            'totalCounts' => $totalCounts,
            'firstCount' => $firstCount['first_count'] ?? null,
            'lastCount' => $lastCount['last_count'] ?? null,
        ];
    }

    /**
     * مجموع شمارش روزانه از تاریخ مشخص به بعد (SQL بومی برای سازگاری)
     */
    public function getDailyTotalsSince(\DateTimeInterface $startDate): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $tableName = $this->getEntityManager()->getClassMetadata(Counter::class)->getTableName();

        $sql = "
            SELECT DATE(created_at) AS day, SUM(quantity) AS totalQuantity
            FROM {$tableName}
            WHERE created_at >= :startDate
            GROUP BY day
            ORDER BY day ASC
        ";

        return $conn->executeQuery($sql, [
            'startDate' => $startDate->format('Y-m-d 00:00:00'),
        ])->fetchAllAssociative();
    }

    /**
     * تعداد شمارش‌های هر کاربر
     */
    public function getCountsByUser(): array
    {
        return $this->createQueryBuilder('c')
            ->select('u.id, u.username, u.firstName, u.lastName, COUNT(c.id) as count')
            ->join('c.user', 'u')
            ->groupBy('u.id', 'u.username', 'u.firstName', 'u.lastName')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
