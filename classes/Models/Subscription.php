<?php
namespace Roadly\Models;

use Roadly\Db;
use Roadly\Format;
use Roadly\Price;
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

    // De prijs (zonder btw) voor een nieuw abonnement van deze klant (PRD Lidmaatschap):
    // met korting als hij al een actief abonnement aan de volle prijs heeft, anders de volle prijs.
    public static function getPriceForCustomer($customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT COUNT(*) FROM subscriptions INNER JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id WHERE vehicles.customer_id = :customer_id AND subscriptions.price = :price AND subscriptions.start_date <= CURDATE() AND subscriptions.end_date >= CURDATE()');
        $statement->bindValue(':customer_id', $customerId);
        $statement->bindValue(':price', Price::getSubscriptionPrice());
        $statement->execute();

        if ($statement->fetchColumn() > 0) {
            return Price::getDiscountSubscriptionPrice();
        }
        return Price::getSubscriptionPrice();
    }

    // Slaat een nieuw abonnement op. Automatisch verlengen bestaat niet meer (X-01), dus auto_renewal staat uit.
    public function save()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('INSERT INTO subscriptions (vehicle_id, start_date, end_date, price, auto_renewal) VALUES (:vehicle_id, :start_date, :end_date, :price, 0)');
        $statement->bindValue(':vehicle_id', $this->getVehicleId());
        $statement->bindValue(':start_date', $this->getStartDate());
        $statement->bindValue(':end_date', $this->getEndDate());
        $statement->bindValue(':price', $this->getPrice());
        $result = $statement->execute();

        $this->setId($conn->lastInsertId());
        return $result;
    }

    // Sluit een abonnement van 1 jaar af vanaf vandaag, met zijn factuur. Geeft de id van de factuur terug.
    // $paidAt is null zolang er niet betaald is.
    // Bestaat het abonnement of de factuur al (een vorige poging lukte maar half), dan komt er geen tweede.
    public static function createWithInvoice($vehicleId, $price, $paymentMethod, $paidAt)
    {
        $current = Vehicle::getCurrentSubscription($vehicleId);
        if ($current) {
            $subscriptionId = $current['subscription_id'];
            $price = $current['price'];

            $existingInvoice = Invoice::getBySubscriptionId($subscriptionId);
            if ($existingInvoice) {
                return $existingInvoice['invoice_id'];
            }
        } else {
            $subscription = new Subscription();
            $subscription->setVehicleId($vehicleId);
            $subscription->setStartDate(date('Y-m-d'));
            $subscription->setEndDate(date('Y-m-d', strtotime('+1 year -1 day')));
            $subscription->setPrice($price);
            $subscription->save();
            $subscriptionId = $subscription->getId();
        }

        $invoice = new Invoice();
        $invoice->setSubscriptionId($subscriptionId);
        $invoice->setAmount($price);
        $invoice->setInvoiceDate(date('Y-m-d'));
        $invoice->setPaymentMethod($paymentMethod);
        $invoice->setPaidAt($paidAt);
        $invoice->save();
        return $invoice->getId();
    }

    // Welke waarschuwing hoort bij deze einddatum (PRD K4.1)? '' als het einde nog meer dan 30 dagen weg is.
    public static function getRenewalWarning($endDate)
    {
        $daysLeft = Subscription::getDaysLeft($endDate);
        if ($daysLeft > 30) {
            return '';
        }
        if ($daysLeft > 14) {
            return '1-maand';
        }
        if ($daysLeft > 7) {
            return '2-weken';
        }
        return '1-week';
    }

    // Vanaf wanneer de klant kan verlengen (dd/mm/jjjj): de dag van de eerste waarschuwing
    public static function getRenewalOpenDate($endDate)
    {
        return Format::date($endDate . ' -30 days');
    }

    // De eerste dag van de nieuwe periode, zoals in de database: 2027-03-14.
    // Loopt het abonnement nog, dan sluit ze aan op de oude periode. Is het verlopen, dan start ze vandaag.
    public static function getRenewalStartDate($vehicleId)
    {
        $current = Vehicle::getCurrentSubscription($vehicleId);
        if ($current) {
            // Zonder factuur is dit de nieuwe periode zelf, van een poging die maar half lukte
            if (!Invoice::getBySubscriptionId($current['subscription_id'])) {
                return $current['start_date'];
            }
            return date('Y-m-d', strtotime($current['end_date'] . ' +1 day'));
        }
        return date('Y-m-d');
    }

    // De laatste dag van een periode van 1 jaar
    public static function getPeriodEndDate($startDate)
    {
        return date('Y-m-d', strtotime($startDate . ' +1 year -1 day'));
    }

    // Waarom de klant dit abonnement nu niet kan verlengen, of '' als het wel kan.
    // Een periode zonder factuur is een poging die maar half lukte: dan mag de klant ze afwerken.
    public static function getRenewalBlockReason($vehicleId)
    {
        $next = Vehicle::getNextSubscription($vehicleId);
        if ($next && Invoice::getBySubscriptionId($next['subscription_id'])) {
            return 'Je abonnement is verlengd tot ' . Format::date($next['end_date']) . '.';
        }

        $current = Vehicle::getCurrentSubscription($vehicleId);
        if ($current && Subscription::getRenewalWarning($current['end_date']) === '' && Invoice::getBySubscriptionId($current['subscription_id'])) {
            return 'Je abonnement loopt tot ' . Format::date($current['end_date']) . '. Verlengen kan vanaf ' . Subscription::getRenewalOpenDate($current['end_date']) . '.';
        }
        return '';
    }

    // Wat de klant over het einde van dit abonnement te zien krijgt, op het dashboard en op Abonnement.
    // 'type' is 'info' of 'warning' voor een melding, of '' als er nog niets moet gebeuren.
    public static function getRenewalNotice($vehicleId)
    {
        $blockReason = Subscription::getRenewalBlockReason($vehicleId);
        if ($blockReason !== '') {
            return ['type' => '', 'text' => $blockReason, 'canRenew' => false];
        }

        $current = Vehicle::getCurrentSubscription($vehicleId);
        if (!$current) {
            $text = 'Dit voertuig heeft nog geen abonnement. Sluit er een af om pech te kunnen melden.';
            $last = Vehicle::getLastSubscription($vehicleId);
            if ($last) {
                $text = 'Je abonnement is verlopen op ' . Format::date($last['end_date']) . '. Verleng het om weer pech te kunnen melden.';
            }
            return ['type' => 'warning', 'text' => $text, 'canRenew' => true];
        }

        // Meer dan 30 dagen en toch verlengen: een vorige poging lukte maar half
        if (Subscription::getRenewalWarning($current['end_date']) === '') {
            return ['type' => 'warning', 'text' => 'Je abonnement is nog niet afgerond. Kies nog hoe je betaalt.', 'canRenew' => true];
        }

        $daysLeft = Subscription::getDaysLeft($current['end_date']);
        $when = 'over ' . $daysLeft . ' dagen, op ' . Format::date($current['end_date']);
        if ($daysLeft === 1) {
            $when = 'morgen';
        } elseif ($daysLeft === 0) {
            $when = 'vandaag';
        }

        $type = 'warning';
        if (Subscription::getRenewalWarning($current['end_date']) === '1-maand') {
            $type = 'info';
        }
        return ['type' => $type, 'text' => 'Je abonnement stopt ' . $when . '. Verleng het om daarna nog pech te kunnen melden.', 'canRenew' => true];
    }

    // De prijs (zonder btw) om dit voertuig te verlengen (PRD Lidmaatschap): met korting als een ANDER voertuig
    // van de klant een actief abonnement aan de volle prijs heeft. getPriceForCustomer() telt ook dit voertuig mee.
    public static function getRenewalPrice($vehicleId, $customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT COUNT(*) FROM subscriptions INNER JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id WHERE vehicles.customer_id = :customer_id AND vehicles.vehicle_id != :vehicle_id AND subscriptions.price = :price AND subscriptions.start_date <= CURDATE() AND subscriptions.end_date >= CURDATE()');
        $statement->bindValue(':customer_id', $customerId);
        $statement->bindValue(':vehicle_id', $vehicleId);
        $statement->bindValue(':price', Price::getSubscriptionPrice());
        $statement->execute();

        if ($statement->fetchColumn() > 0) {
            return Price::getDiscountSubscriptionPrice();
        }
        return Price::getSubscriptionPrice();
    }

    // Verlengt het abonnement met 1 jaar, met een factuur. Geeft de id van de factuur terug.
    // Controleer eerst met getRenewalBlockReason() of verlengen mag.
    public static function renewWithInvoice($vehicleId, $price, $paymentMethod, $paidAt)
    {
        // Verlopen (of een half gelukte poging van vandaag): een nieuw abonnement vanaf vandaag
        $current = Vehicle::getCurrentSubscription($vehicleId);
        if (!$current || !Invoice::getBySubscriptionId($current['subscription_id'])) {
            return Subscription::createWithInvoice($vehicleId, $price, $paymentMethod, $paidAt);
        }

        // Bestaat de volgende periode al (een vorige poging lukte maar half), dan ontbreekt alleen de factuur
        $next = Vehicle::getNextSubscription($vehicleId);
        if ($next) {
            $subscriptionId = $next['subscription_id'];
            $price = $next['price'];
        } else {
            $startDate = Subscription::getRenewalStartDate($vehicleId);
            $subscription = new Subscription();
            $subscription->setVehicleId($vehicleId);
            $subscription->setStartDate($startDate);
            $subscription->setEndDate(Subscription::getPeriodEndDate($startDate));
            $subscription->setPrice($price);
            $subscription->save();
            $subscriptionId = $subscription->getId();
        }

        $invoice = new Invoice();
        $invoice->setSubscriptionId($subscriptionId);
        $invoice->setAmount($price);
        $invoice->setInvoiceDate(date('Y-m-d'));
        $invoice->setPaymentMethod($paymentMethod);
        $invoice->setPaidAt($paidAt);
        $invoice->save();
        return $invoice->getId();
    }

    // De tellers en teksten van het abonnement op het klantendashboard met 1 voertuig (KB1, ALG6 #64).
    // $vehicleCard is een kaart uit Vehicle::getDashboardCards().
    public static function getDashboardSummary($vehicleCard, $callsIncluded)
    {
        $summary = [
            'callsCounter' => $vehicleCard['callsLeft'] . '/' . $callsIncluded,
            'daysLeft' => 0,
            'daysLeftLabel' => 'dagen tot het einde',
            'period' => '',
            'periodText' => '',
            'endDate' => '',
            'endText' => '',
        ];

        $subscription = $vehicleCard['subscription'];
        if ($subscription) {
            $summary['daysLeft'] = Subscription::getDaysLeft($subscription['end_date']);
            $summary['period'] = Format::date($subscription['start_date']) . ' tot ' . Format::date($subscription['end_date']);
            $summary['endDate'] = Format::date($subscription['end_date']);
            $summary['periodText'] = 'Verlengt niet automatisch.';
            $summary['endText'] = 'loopt tot ' . $summary['endDate'];

            // Al verlengd: de tekst van de nieuwe periode
            if ($vehicleCard['isRenewed']) {
                $summary['periodText'] = $vehicleCard['renewal']['text'];
                $summary['daysLeftLabel'] = 'dagen tot je nieuwe periode';
            }
        }

        return $summary;
    }
}
