<?php
namespace Roadly\Models;

use Roadly\Db;
use PDO;
use Exception;

// Eén abonnement: 1 voertuig, 1 periode van een jaar (tabel subscriptions).
// Dit is de basis uit issue #42. Methodes zoals afsluiten, verlengen of de korting
// komen erbij in de issues van het abonnement (KA2, KA3, KA4).
class Subscription
{
    private $id;
    private $vehicleId;
    private $startDate;
    private $endDate;
    private $price;
    private $vehicleChangedAt;

    // Haalt één abonnement op als rij uit de database (sleutels = kolomnamen), of false
    public static function getById($subscriptionId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM subscriptions WHERE subscription_id = :subscription_id');
        $statement->bindValue(':subscription_id', $subscriptionId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
        return $this;
    }

    public function getVehicleId()
    {
        return $this->vehicleId;
    }

    public function setVehicleId($vehicleId)
    {
        if (empty($vehicleId)) {
            throw new Exception('Kies een voertuig voor het abonnement.');
        }
        $this->vehicleId = $vehicleId;
        return $this;
    }

    // Datum zoals in de database: 2026-03-14
    public function getStartDate()
    {
        return $this->startDate;
    }

    public function setStartDate($startDate)
    {
        if (empty($startDate)) {
            throw new Exception('Het abonnement heeft een startdatum nodig.');
        }
        $this->startDate = $startDate;
        return $this;
    }

    public function getEndDate()
    {
        return $this->endDate;
    }

    // Roep eerst setStartDate() op: de einddatum moet erna liggen
    public function setEndDate($endDate)
    {
        if (empty($endDate) || $endDate <= $this->startDate) {
            throw new Exception('De einddatum moet na de startdatum liggen.');
        }
        $this->endDate = $endDate;
        return $this;
    }

    // Prijs zonder btw, vast bij het afsluiten (Price::getSubscriptionPrice() of de korting)
    public function getPrice()
    {
        return $this->price;
    }

    public function setPrice($price)
    {
        if ($price <= 0) {
            throw new Exception('De prijs van het abonnement moet groter zijn dan 0.');
        }
        $this->price = $price;
        return $this;
    }

    // Datum waarop de klant in deze periode zijn voertuig wijzigde, of null
    public function getVehicleChangedAt()
    {
        return $this->vehicleChangedAt;
    }

    public function setVehicleChangedAt($vehicleChangedAt)
    {
        $this->vehicleChangedAt = $vehicleChangedAt;
        return $this;
    }

    // Aantal dagen van vandaag tot de einddatum (2026-03-14). round() vangt het uur zomertijd op.
    public static function getDaysLeft($endDate)
    {
        return (int) round((strtotime($endDate) - strtotime('today')) / 86400);
    }
}
