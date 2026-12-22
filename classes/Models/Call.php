<?php
require_once __DIR__ . '/../Db.php';

// Een pechoproep. Voorlopig alleen de labels en opmaak, op één plek voor alle pagina's.
// De queries komen erbij zodra de pagina's echte oproepen uit de database tonen.
class Call
{
    // Status zoals calls.status in database/schema.sql => tekst op de badge.
    // De code is ook de CSS-klasse van de badge (badge--onderweg).
    public static function getStatusLabel($status)
    {
        $labels = [
            'wachten' => 'Wachten op hulp',
            'toegewezen' => 'Toegewezen',
            'onderweg' => 'Onderweg',
            'bezig' => 'Bezig',
            'opgelost' => 'Opgelost',
            'garage' => 'Doorverwezen naar garage',
            'geannuleerd' => 'Geannuleerd',
        ];
        return $labels[$status];
    }

    // Soort pech zoals calls.breakdown_type in database/schema.sql => tekst op het scherm
    public static function getBreakdownTypeLabel($breakdownType)
    {
        $labels = [
            'battery' => 'Batterij leeg',
            'tyre' => 'Lekke band',
            'engine' => 'Motorpanne',
            'other' => 'Iets anders',
        ];
        return $labels[$breakdownType];
    }

    // 4.2 wordt "4,2 km"
    public static function formatDistance($distanceKm)
    {
        return number_format($distanceKm, 1, ',', '') . ' km';
    }
}
