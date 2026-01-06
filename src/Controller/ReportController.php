<?php

namespace App\Controller;

use App\Repository\CounterRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use App\Repository\WarehouseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use IntlDateFormatter;

#[Route('/report')]
#[IsGranted('ROLE_DASHBOARD_VIEW')]
final class ReportController extends AbstractController
{
    #[Route('', name: 'app_report_index', methods: ['GET'])]
    public function index(
        CounterRepository $counterRepository,
        ProductRepository $productRepository,
        WarehouseRepository $warehouseRepository,
        UserRepository $userRepository
    ): Response {
        // آمار کلی
        $totalCounters = (int) $counterRepository->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();
        
        $totalQuantity = (int) $counterRepository->createQueryBuilder('c')
            ->select('SUM(c.quantity)')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;
        
        $totalProducts = (int) $productRepository->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();
        
        $totalWarehouses = (int) $warehouseRepository->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->getQuery()
            ->getSingleScalarResult();
        
        $totalUsers = (int) $userRepository->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->getQuery()
            ->getSingleScalarResult();
        
        $activeUsers = (int) $counterRepository->createQueryBuilder('c')
            ->select('COUNT(DISTINCT c.user)')
            ->getQuery()
            ->getSingleScalarResult();

        // آمار روزانه (30 روز گذشته)
        $daysWindow = 30;
        $startDate = (new \DateTimeImmutable('today'))->modify('-' . ($daysWindow - 1) . ' days');
        $dailyCounts = $counterRepository->getDailyTotalsSince($startDate);
        $dailyCountsMap = [];
        foreach ($dailyCounts as $item) {
            $dailyCountsMap[$item['day']] = (int) $item['totalQuantity'];
        }

        $formatter = new IntlDateFormatter(
            'fa_IR@calendar=persian',
            IntlDateFormatter::MEDIUM,
            IntlDateFormatter::NONE,
            null,
            IntlDateFormatter::TRADITIONAL,
            'yyyy/MM/dd'
        );

        $dailyChartLabels = [];
        $dailyChartData = [];
        for ($i = 0; $i < $daysWindow; $i++) {
            $currentDate = $startDate->modify("+{$i} days");
            $key = $currentDate->format('Y-m-d');
            $dailyChartLabels[] = $formatter->format($currentDate);
            $dailyChartData[] = $dailyCountsMap[$key] ?? 0;
        }

        // آمار هفتگی (12 هفته گذشته) - ساده شده
        $weeksWindow = 12;
        $weeklyData = [];
        for ($i = 0; $i < $weeksWindow; $i++) {
            $weekStart = new \DateTime('today');
            $weekStart->modify('-' . (($weeksWindow - $i) * 7) . ' days');
            $weekStart->modify('monday this week');
            $weekEnd = clone $weekStart;
            $weekEnd->modify('+6 days');
            
            $weekTotal = (int) $counterRepository->createQueryBuilder('c')
                ->select('SUM(c.quantity)')
                ->where('c.createdAt >= :start AND c.createdAt <= :end')
                ->setParameter('start', $weekStart->format('Y-m-d 00:00:00'))
                ->setParameter('end', $weekEnd->format('Y-m-d 23:59:59'))
                ->getQuery()
                ->getSingleScalarResult() ?? 0;
            
            $weekLabel = $formatter->format($weekStart) . ' - ' . $formatter->format($weekEnd);
            $weeklyData[] = [
                'label' => $weekLabel,
                'value' => $weekTotal
            ];
        }

        // آمار ماهانه (12 ماه گذشته) - ساده شده
        $monthsWindow = 12;
        $monthlyData = [];
        $monthFormatter = new IntlDateFormatter(
            'fa_IR@calendar=persian',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            null,
            IntlDateFormatter::TRADITIONAL,
            'yyyy/MM'
        );
        
        for ($i = 0; $i < $monthsWindow; $i++) {
            $monthStart = new \DateTime('first day of this month');
            $monthStart->modify('-' . ($monthsWindow - $i - 1) . ' months');
            $monthEnd = clone $monthStart;
            $monthEnd->modify('last day of this month');
            
            $monthTotal = (int) $counterRepository->createQueryBuilder('c')
                ->select('SUM(c.quantity)')
                ->where('c.createdAt >= :start AND c.createdAt <= :end')
                ->setParameter('start', $monthStart->format('Y-m-d 00:00:00'))
                ->setParameter('end', $monthEnd->format('Y-m-d 23:59:59'))
                ->getQuery()
                ->getSingleScalarResult() ?? 0;
            
            $monthlyData[] = [
                'label' => $monthFormatter->format($monthStart),
                'value' => $monthTotal
            ];
        }

        // آمار کاربران
        $userCounts = $counterRepository->getUserCounts();
        $userCounts = array_map(static function ($item) {
            $displayName = trim(($item['firstName'] ?? '').' '.($item['lastName'] ?? ''));
            $item['displayName'] = $displayName !== '' ? $displayName : ($item['username'] ?? '');
            return $item;
        }, $userCounts);

        $userChartLabels = [];
        $userChartData = [];
        foreach ($userCounts as $item) {
            $userChartLabels[] = $item['displayName'] ?? $item['username'];
            $userChartData[] = (int) $item['totalQuantity'];
        }

        // آمار انبارها
        $warehouseCounts = $counterRepository->getTotalCountedProductsByWarehouse();
        $warehouseChartLabels = [];
        $warehouseChartData = [];
        foreach ($warehouseCounts as $item) {
            $warehouseChartLabels[] = $item['name'] . ' (' . $item['code'] . ')';
            $warehouseChartData[] = (int) $item['total'];
        }

        // آمار محصولات (10 محصول برتر)
        $topProducts = $counterRepository->createQueryBuilder('c')
            ->select('p.id, p.name, p.barcode, SUM(c.quantity) as totalQuantity')
            ->join('c.product', 'p')
            ->groupBy('p.id', 'p.name', 'p.barcode')
            ->orderBy('totalQuantity', 'DESC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();

        $productChartLabels = [];
        $productChartData = [];
        foreach ($topProducts as $item) {
            $productChartLabels[] = $item['name'];
            $productChartData[] = (int) $item['totalQuantity'];
        }

        // محاسبه میانگین‌ها
        $dailyAverage = count($dailyChartData) > 0 ? array_sum($dailyChartData) / count($dailyChartData) : 0;
        $weeklyAverage = count($weeklyData) > 0 ? array_sum(array_column($weeklyData, 'value')) / count($weeklyData) : 0;
        $monthlyAverage = count($monthlyData) > 0 ? array_sum(array_column($monthlyData, 'value')) / count($monthlyData) : 0;

        return $this->render('report/index.html.twig', [
            'totalCounters' => $totalCounters,
            'totalQuantity' => $totalQuantity,
            'totalProducts' => $totalProducts,
            'totalWarehouses' => $totalWarehouses,
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'dailyChartLabels' => $dailyChartLabels,
            'dailyChartData' => $dailyChartData,
            'dailyAverage' => $dailyAverage,
            'weeklyData' => $weeklyData,
            'weeklyAverage' => $weeklyAverage,
            'monthlyData' => $monthlyData,
            'monthlyAverage' => $monthlyAverage,
            'userChartLabels' => $userChartLabels,
            'userChartData' => $userChartData,
            'warehouseChartLabels' => $warehouseChartLabels,
            'warehouseChartData' => $warehouseChartData,
            'productChartLabels' => $productChartLabels,
            'productChartData' => $productChartData,
            'userCounts' => $userCounts,
            'warehouseCounts' => $warehouseCounts,
            'topProducts' => $topProducts,
        ]);
    }
}

