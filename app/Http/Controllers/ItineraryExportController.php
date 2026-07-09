<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\Http\Response;

class ItineraryExportController extends Controller
{
    /** Build and download an .ics calendar for a trip's planned items. */
    public function export(Trip $trip): Response
    {
        $trip->load('days.items');

        // Trip lifecycle: draft -> ... -> exported (PRD §5.2).
        if ($trip->status === 'draft') {
            $trip->update(['status' => 'exported']);
        }

        $tz = (string) config('agent.itinerary_timezone', 'Asia/Shanghai');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Wayfarer//Travel Planning Agent//ZH',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->esc($trip->title ?: 'Wayfarer 行程'),
            'X-WR-TIMEZONE:'.$tz,
        ];

        // VTIMEZONE so strict clients can resolve TZID without external data.
        foreach ($this->vTimezone($tz) as $tl) {
            $lines[] = $tl;
        }

        $stamp = Carbon::now('UTC')->format('Ymd\THis\Z');

        foreach ($trip->days as $day) {
            if (! $day->date) {
                continue;
            }

            foreach ($day->items as $item) {
                $descParts = ['类型：'.($item->type ?: 'item')];
                if (! empty($item->meta['price'])) {
                    $descParts[] = '价格：'.$item->meta['price'].' '.($item->meta['currency'] ?? '');
                }
                if (! empty($item->meta['note'])) {
                    $descParts[] = $item->meta['note'];
                }
                if (! empty($item->meta['booking_link'])) {
                    $descParts[] = '预订：'.$item->meta['booking_link'];
                }

                $loc = '';
                if (! empty($item->meta['lat']) && ! empty($item->meta['lon'])) {
                    $loc = $item->meta['lat'].','.$item->meta['lon'];
                }

                // Stable UID per item: re-exporting updates instead of duplicating.
                $uid = 'wayfarer-trip'.$trip->id.'-item'.($item->id ?? ($day->id.'-'.$item->sort_order)).'@wayfarer';

                $lines[] = 'BEGIN:VEVENT';
                $lines[] = 'UID:'.$uid;
                $lines[] = 'DTSTAMP:'.$stamp;

                if ($item->start_at) {
                    // Timed event in the trip's local timezone (TZID, not UTC).
                    $start = Carbon::parse($day->date->format('Y-m-d').' '.$item->start_at->format('H:i'));
                    $end = $start->copy()->addMinutes($item->duration_min ?: 60);
                    $lines[] = 'DTSTART;TZID='.$tz.':'.$start->format('Ymd\THis');
                    $lines[] = 'DTEND;TZID='.$tz.':'.$end->format('Ymd\THis');
                } else {
                    // Untimed items become all-day events (no silent drops).
                    $lines[] = 'DTSTART;VALUE=DATE:'.$day->date->format('Ymd');
                    $lines[] = 'DTEND;VALUE=DATE:'.$day->date->copy()->addDay()->format('Ymd');
                }

                $lines[] = 'SUMMARY:'.$this->esc($item->title ?: '(未命名)');
                if ($loc) {
                    $lines[] = 'LOCATION:'.$this->esc($loc);
                }
                $lines[] = 'DESCRIPTION:'.$this->esc(implode("\n", $descParts));
                $lines[] = 'END:VEVENT';
            }
        }

        $lines[] = 'END:VCALENDAR';

        // RFC 5545 line folding (<=75 octets, UTF-8 safe).
        $folded = [];
        foreach ($lines as $l) {
            foreach ($this->fold($l) as $seg) {
                $folded[] = $seg;
            }
        }

        $ics = implode("\r\n", $folded);

        // Trip date label (YY-MM-dd) appended to the filename for easy identification.
        $firstDay = $trip->days->sortBy('date')->first();
        $dateLabel = $firstDay && $firstDay->date ? $firstDay->date->format('y-m-d') : '';

        // ASCII fallback + RFC 5987 UTF-8 filename so Chinese titles survive.
        $nameBase = $trip->title ?: 'Wayfarer '.$trip->id;
        $ascii = 'wayfarer-trip-'.$trip->id.($dateLabel ? '-'.$dateLabel : '').'.ics';
        $utf8 = rawurlencode($nameBase.($dateLabel ? ' '.$dateLabel : '')).'.ics';

        // macOS: the UI shows a confirm dialog and opens the calendar inline
        // (so the system Calendar app catches it) instead of downloading a file.
        // Other platforms keep the file-download behaviour.
        $inline = request()->query('inline') === '1' || request()->query('inline') === 'true';
        $disposition = ($inline ? 'inline' : 'attachment')
            .'; filename="'.$ascii.'"; filename*=UTF-8\'\''.$utf8;

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => $disposition,
        ]);
    }

    /** Build and download a plain-text itinerary (no external deps). */
    public function exportText(Trip $trip): Response
    {
        $trip->load('days.items');

        $weekdays = ['日', '一', '二', '三', '四', '五', '六'];
        $cur = $trip->currency ?? 'CNY';
        $sym = $cur === 'USD' ? '$' : ($cur === 'EUR' ? '€' : '¥');

        $lines = [];
        $lines[] = $trip->title ?: 'Wayfarer 行程';
        $lines[] = str_repeat('=', mb_strlen($trip->title ?: 'Wayfarer 行程', 'UTF-8'));
        $lines[] = '';
        $lines[] = "天数：{$trip->days->count()} 天";
        if ($trip->destination) {
            $lines[] = "目的地：{$trip->destination}";
        }
        if ($trip->budget_total) {
            $lines[] = "总预算：{$sym}".number_format($trip->budget_total, 0);
        }
        $lines[] = '';

        $spent = 0;
        foreach ($trip->days as $day) {
            $lines[] = "第 {$day->day_index} 天";
            if ($day->date) {
                $lines[] = "  {$day->date->format('Y-m-d')} 周{$weekdays[$day->date->dayOfWeek]}";
            }
            if ($day->day_budget) {
                $lines[] = "  当日预算：{$sym}".number_format($day->day_budget, 0);
            }
            $lines[] = '  '.str_repeat('-', 24);
            foreach ($day->items as $item) {
                $time = $item->start_at ? $item->start_at->format('H:i') : '    ';
                $typeLabel = match ($item->type) {
                    'flight' => '航班', 'hotel', 'lodging' => '住宿', 'poi' => '景点',
                    'transit' => '交通', 'meal' => '餐饮', 'buffer' => '休息',
                    'activity' => '活动', default => $item->type,
                };
                $line = "  [{$time}] ({$typeLabel}) {$item->title}";
                if (isset($item->meta['price']) && $item->meta['price'] !== null) {
                    $line .= "  {$sym}".number_format($item->meta['price'], 0);
                    $spent += (float) $item->meta['price'];
                }
                $lines[] = $line;
                if (! empty($item->meta['note'])) {
                    $lines[] = "        — {$item->meta['note']}";
                }
            }
            $lines[] = '';
        }

        $lines[] = str_repeat('=', mb_strlen($trip->title ?: 'Wayfarer 行程', 'UTF-8'));
        $lines[] = "已规划花费合计：{$sym}".number_format($spent, 0);
        if ($trip->budget_total) {
            $left = $trip->budget_total - $spent;
            $lines[] = "剩余预算：{$sym}".number_format($left, 0);
        }
        $lines[] = '';
        $lines[] = '由 Wayfarer 生成 · 仅包含真实 POI / 路线 / 汇率数据';

        $text = implode("\n", $lines);

        // YY-MM-dd date label appended to the filename (matches .ics convention).
        $firstDay = $trip->days->sortBy('date')->first();
        $dateLabel = $firstDay && $firstDay->date ? $firstDay->date->format('y-m-d') : '';

        $nameBase = $trip->title ?: 'Wayfarer '.$trip->id;
        $ascii = 'wayfarer-trip-'.$trip->id.($dateLabel ? '-'.$dateLabel : '').'.txt';
        $utf8 = rawurlencode($nameBase.($dateLabel ? ' '.$dateLabel : '')).'.txt';
        $disposition = 'attachment; filename="'.$ascii.'"; filename*=UTF-8\'\''.$utf8;

        return response($text, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => $disposition,
        ]);
    }

    /** Minimal VTIMEZONE block for a fixed-offset zone (e.g. Asia/Shanghai, no DST). */
    private function vTimezone(string $tz): array
    {
        try {
            $offset = (new \DateTimeZone($tz))->getOffset(new \DateTime('now', new \DateTimeZone('UTC')));
        } catch (\Throwable $e) {
            return [];
        }
        $sign = $offset >= 0 ? '+' : '-';
        $offset = abs($offset);
        $hh = str_pad((string) intdiv($offset, 3600), 2, '0', STR_PAD_LEFT);
        $mm = str_pad((string) intdiv($offset % 3600, 60), 2, '0', STR_PAD_LEFT);
        $off = $sign.$hh.$mm;

        return [
            'BEGIN:VTIMEZONE',
            'TZID:'.$tz,
            'BEGIN:STANDARD',
            'DTSTART:19700101T000000',
            'TZOFFSETFROM:'.$off,
            'TZOFFSETTO:'.$off,
            'TZNAME:'.($tz === 'Asia/Shanghai' ? 'CST' : $tz),
            'END:STANDARD',
            'END:VTIMEZONE',
        ];
    }

    /** RFC 5545 line folding: <=75 octets per line, never splitting a UTF-8 char. */
    private function fold(string $line): array
    {
        if (strlen($line) <= 75) {
            return [$line];
        }
        $out = [];
        $bytes = $line;
        while (strlen($bytes) > 75) {
            $cut = 75;
            while ($cut > 0 && (ord($bytes[$cut]) & 0xC0) === 0x80) {
                $cut--;
            }
            $out[] = substr($bytes, 0, $cut);
            $bytes = ' '.substr($bytes, $cut);
        }
        $out[] = $bytes;

        return $out;
    }

    /** RFC 5545 text escaping. */
    private function esc(string $text): string
    {
        $text = str_replace(["\\", ';', ','], ["\\\\", '\\;', '\\,'], $text);
        $text = str_replace(["\r\n", "\r", "\n"], '\\n', $text);

        return $text;
    }
}
