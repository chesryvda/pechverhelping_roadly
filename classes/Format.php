<?php
namespace Roadly;

// Eén plek om datums en bedragen te tonen, zodat elke pagina ze op dezelfde manier schrijft.
// De databank bewaart een datum als 2026-03-14 en een bedrag als 242.00.
class Format
{
    // 2026-03-14 wordt 14/03/2026
    public static function date($date)
    {
        return date('d/m/Y', strtotime($date));
    }

    // 2026-03-14 14:05:00 wordt 14/03/2026 14:05
    public static function dateTime($dateTime)
    {
        return date('d/m/Y H:i', strtotime($dateTime));
    }

    // 242 wordt "€ 242,00" en 31120 wordt "€ 31.120,00". Een negatief bedrag krijgt het minteken vooraan: "-€ 120,00".
    // Tussen € en het bedrag staat een vaste spatie (\u{00A0}), zodat ze nooit op twee regels komen.
    public static function money($amount)
    {
        if ($amount < 0) {
            return "-€\u{00A0}" . number_format(abs($amount), 2, ',', '.');
        }
        return "€\u{00A0}" . number_format($amount, 2, ',', '.');
    }

    // 2026-03-14 14:05:00 wordt 14:05
    public static function time($dateTime)
    {
        return date('H:i', strtotime($dateTime));
    }

    // Hoe lang iets geleden is, kort genoeg voor een teller: "45 min", "9 u" of "24 d".
    // Zo past een oude oproep (bv. uit de testdata) ook nog in een teller op een smal scherm.
    public static function elapsed($minutes)
    {
        if ($minutes < 60) {
            return $minutes . ' min';
        }
        if ($minutes < 24 * 60) {
            return floor($minutes / 60) . ' u';
        }
        return floor($minutes / (24 * 60)) . ' d';
    }
}
