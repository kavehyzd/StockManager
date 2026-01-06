<?php

namespace App\Controller;

use App\Repository\CounterRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use IntlDateFormatter;

#[IsGranted('ROLE_DASHBOARD_VIEW')]
final class DefaultController extends AbstractController
{
    #[Route('/', name: 'app_default')]
    public function index(CounterRepository $counterRepository): Response
    {
        $daysWindow = 20;
        $startDate = (new \DateTimeImmutable('today'))->modify('-' . ($daysWindow - 1) . ' days');

        // مجموع کالاهای شمارش شده هر انبار
        $warehouseCounts = $counterRepository->getTotalCountedProductsByWarehouse();
        
        // لیست کاربران و تعداد شمارش‌هایشان
        $userCounts = $counterRepository->getUserCounts();
        $userCounts = array_map(static function ($item) {
            $displayName = trim(($item['firstName'] ?? '').' '.($item['lastName'] ?? ''));
            $item['displayName'] = $displayName !== '' ? $displayName : ($item['username'] ?? '');
            return $item;
        }, $userCounts);
        
        // شمارش‌ها به صورت روزانه (۲۰ روز گذشته)
        $dailyCounts = $counterRepository->getDailyTotalsSince($startDate);
        $dailyCountsMap = [];
        foreach ($dailyCounts as $item) {
            $dailyCountsMap[$item['day']] = (int) $item['totalQuantity'];
        }

        // آماده‌سازی داده‌های نمودار روزانه با تقویم شمسی
        $dailyChartLabels = [];
        $dailyChartData = [];
        $formatter = new IntlDateFormatter(
            'fa_IR@calendar=persian',
            IntlDateFormatter::MEDIUM,
            IntlDateFormatter::NONE,
            null,
            IntlDateFormatter::TRADITIONAL,
            'yyyy/MM/dd'
        );

        for ($i = 0; $i < $daysWindow; $i++) {
            $currentDate = $startDate->modify("+{$i} days");
            $key = $currentDate->format('Y-m-d');
            $dailyChartLabels[] = $formatter->format($currentDate);
            $dailyChartData[] = $dailyCountsMap[$key] ?? 0;
        }

        $dailyAverage = count($dailyChartData) > 0 ? array_sum($dailyChartData) / count($dailyChartData) : 0;
        
        // آماده‌سازی داده‌های نمودار کاربران
        $userChartLabels = [];
        $userChartData = [];
        foreach ($userCounts as $item) {
            $userChartLabels[] = $item['displayName'] ?? $item['username'];
            $userChartData[] = (int) $item['totalQuantity'];
        }

        // آماده‌سازی داده‌های نمودار انبارها
        $warehouseChartLabels = [];
        $warehouseChartData = [];
        foreach ($warehouseCounts as $item) {
            $warehouseChartLabels[] = $item['name'] . ' (' . $item['code'] . ')';
            $warehouseChartData[] = (int) $item['total'];
        }

        return $this->render('default/index.html.twig', [
            'controller_name' => 'DefaultController',
            'warehouseCounts' => $warehouseCounts,
            'userCounts' => $userCounts,
            'dailyChartLabels' => $dailyChartLabels,
            'dailyChartData' => $dailyChartData,
            'dailyAverage' => $dailyAverage,
            'userChartLabels' => $userChartLabels,
            'userChartData' => $userChartData,
            'warehouseChartLabels' => $warehouseChartLabels,
            'warehouseChartData' => $warehouseChartData,
        ]);
    }
}
