<?php

namespace App\Twig;

use IntlDateFormatter;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('persian_date', [$this, 'formatPersianDate']),
        ];
    }

    public function formatPersianDate($date, string $format = 'Y/m/d H:i'): string
    {
        // اگر رشته بود (مثل "now")، آن را به DateTime تبدیل کن
        if (is_string($date)) {
            try {
                $date = new \DateTime($date);
            } catch (\Exception $e) {
                return '-';
            }
        }

        if (!$date instanceof \DateTimeInterface) {
            return '-';
        }

        // تبدیل فرمت PHP به فرمت IntlDateFormatter
        // Y -> yyyy, m -> MM, d -> dd, H -> HH, i -> mm, s -> ss
        $intlFormat = str_replace(
            ['Y', 'm', 'd', 'H', 'i', 's'],
            ['yyyy', 'MM', 'dd', 'HH', 'mm', 'ss'],
            $format
        );

        // ایجاد formatter با locale فارسی و تقویم شمسی
        // استفاده از NONE برای date و time تا فرمت سفارشی ما اعمال شود
        $formatter = new IntlDateFormatter(
            'fa_IR@calendar=persian',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            'Asia/Tehran',
            IntlDateFormatter::TRADITIONAL,
            $intlFormat
        );

        $result = $formatter->format($date);
        
        // اگر فرمت خالی برگرداند یا false بود، از روش جایگزین استفاده کن
        if ($result === false || empty($result)) {
            // اگر فقط سال خواسته شده (مثل "Y")
            if ($format === 'Y') {
                $formatter = new IntlDateFormatter(
                    'fa_IR@calendar=persian',
                    IntlDateFormatter::NONE,
                    IntlDateFormatter::NONE,
                    'Asia/Tehran',
                    IntlDateFormatter::TRADITIONAL,
                    'yyyy'
                );
                $result = $formatter->format($date);
            } elseif (strpos($format, 'H') !== false || strpos($format, 'i') !== false) {
                // اگر زمان هم در فرمت است، از فرمت کامل استفاده کن
                $formatter = new IntlDateFormatter(
                    'fa_IR@calendar=persian',
                    IntlDateFormatter::NONE,
                    IntlDateFormatter::NONE,
                    'Asia/Tehran',
                    IntlDateFormatter::TRADITIONAL,
                    'yyyy/MM/dd HH:mm'
                );
                $result = $formatter->format($date);
            } else {
                // فقط تاریخ
                $formatter = new IntlDateFormatter(
                    'fa_IR@calendar=persian',
                    IntlDateFormatter::NONE,
                    IntlDateFormatter::NONE,
                    'Asia/Tehran',
                    IntlDateFormatter::TRADITIONAL,
                    'yyyy/MM/dd'
                );
                $result = $formatter->format($date);
            }
        }

        return $result ?: '-';
    }
}

