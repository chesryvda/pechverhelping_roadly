<?php
namespace Roadly\Models;

use Roadly\Db;
use PDO;

class Helper
{
    // Haalt één pechverhelper op als rij uit de database (sleutels = kolomnamen), of false
    public static function getById($helperId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM helpers WHERE helper_id = :helper_id');
        $statement->bindValue(':helper_id', $helperId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Geeft de codes van de voertuigtypes die de pechverhelper kan vervoeren, bv. ['bestelwagen', 'personenwagen']
    public static function getVehicleTypes($helperId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT vehicle_type FROM helper_vehicle_types WHERE helper_id = :helper_id ORDER BY vehicle_type');
        $statement->bindValue(':helper_id', $helperId);
        $statement->execute();
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        $vehicleTypes = [];
        foreach ($rows as $row) {
            $vehicleTypes[] = $row['vehicle_type'];
        }
        return $vehicleTypes;
    }

    // Voertuigtypes die een pechverhelper kan vervoeren: code zoals vehicle_types.vehicle_type => label
    public static function getVehicleTypeLabels()
    {
        return [
            'motorfiets' => 'Motorfiets',
            'personenwagen' => 'Personenwagen',
            'bestelwagen' => 'Bestelwagen',
            'camper' => 'Camper',
        ];
    }

    // Shiftstatus zoals helpers.shift_status => tekst op de badge
    public static function getShiftLabel($shiftStatus)
    {
        $labels = [
            'beschikbaar' => 'Beschikbaar',
            'pauze' => 'Pauze',
            'offline' => 'Uitgeklokt',
        ];
        return $labels[$shiftStatus];
    }

    // Een pechverhelper mag max. 3 voorstellen per kalenderweek weigeren (PRD Toewijzing)
    public static function getMaxRefusalsPerWeek()
    {
        return 3;
    }

    // true als de pechverhelper deze week nog een voorstel mag weigeren
    public static function canRefuse($refusalsThisWeek)
    {
        return $refusalsThisWeek < Helper::getMaxRefusalsPerWeek();
    }

    // Zet is_active om naar de tekst op de badge
    public static function getAccountLabel($isActive)
    {
        if ($isActive == 1) {
            return 'Actief';
        }
        return 'Gedeactiveerd';
    }

    // Zet is_active om naar de CSS-klasse van de badge (badge--actief of badge--gedeactiveerd)
    public static function getAccountBadge($isActive)
    {
        if ($isActive == 1) {
            return 'actief';
        }
        return 'gedeactiveerd';
    }
}
