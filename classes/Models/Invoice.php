<?php
namespace Roadly\Models;

use Roadly\Db;
use Roadly\Price;
use Roadly\Format;
use PDO;
use Exception;

// Eén factuur (tabel invoices): voor een abonnement óf voor een extra oproep, nooit allebei.
// Dit is de basis uit issue #42. Een factuur maken (T-07) hoort bij het issue van het abonnement (KA2);
// de andere issues roepen die methode alleen op.
class Invoice
{
    private $id;
    private $subscriptionId;
    private $callId;
    private $amount;
    private $invoiceDate;
    private $paymentMethod;
    private $paidAt;

    // Haalt één factuur op als rij uit de database (sleutels = kolomnamen), of false
    public static function getById($invoiceId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM invoices WHERE invoice_id = :invoice_id');
        $statement->bindValue(':invoice_id', $invoiceId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // De betaalwijzen zoals invoices.payment_method => tekst op het scherm (zoals in registratie-betalen.php)
    public static function getPaymentMethods()
    {
        return [
            'now' => 'Nu betalen',
            'invoice' => 'Met factuur',
        ];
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

    // Een factuur hoort bij een abonnement óf bij een extra oproep: vul er één in
    public function getSubscriptionId()
    {
        return $this->subscriptionId;
    }

    public function setSubscriptionId($subscriptionId)
    {
        $this->subscriptionId = $subscriptionId;
        return $this;
    }

    public function getCallId()
    {
        return $this->callId;
    }

    public function setCallId($callId)
    {
        $this->callId = $callId;
        return $this;
    }

    // Bedrag zonder btw: Price::getSubscriptionPrice(), de korting of Price::getExtraCallPrice()
    public function getAmount()
    {
        return $this->amount;
    }

    public function setAmount($amount)
    {
        if ($amount <= 0) {
            throw new Exception('Het bedrag van de factuur moet groter zijn dan 0.');
        }
        $this->amount = $amount;
        return $this;
    }

    // Datum zoals in de database: 2026-03-14
    public function getInvoiceDate()
    {
        return $this->invoiceDate;
    }

    public function setInvoiceDate($invoiceDate)
    {
        if (empty($invoiceDate)) {
            throw new Exception('De factuur heeft een datum nodig.');
        }
        $this->invoiceDate = $invoiceDate;
        return $this;
    }

    public function getPaymentMethod()
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod($paymentMethod)
    {
        if (!array_key_exists($paymentMethod, Invoice::getPaymentMethods())) {
            throw new Exception('Kies hoe je wilt betalen.');
        }
        $this->paymentMethod = $paymentMethod;
        return $this;
    }

    // Datum en uur van betaling, of null zolang de factuur openstaat
    public function getPaidAt()
    {
        return $this->paidAt;
    }

    public function setPaidAt($paidAt)
    {
        $this->paidAt = $paidAt;
        return $this;
    }

    // Toegevoegd door Pechverhelper (PV5, #61). Slaat een nieuwe factuur op en werkt voor beide soorten:
    // een abonnementsfactuur (setSubscriptionId(), bv. in KA2) of een factuur voor een extra oproep (setCallId()).
    // Vul er precies één in. MySQL 5.7 voert de CHECK-regel in schema.sql niet uit, daarom controleert de klasse het.
    // Roep eerst ook setAmount(), setInvoiceDate() en setPaymentMethod() op.
    public function save()
    {
        if (empty($this->getSubscriptionId()) && empty($this->getCallId())) {
            throw new Exception('Een factuur hoort bij een abonnement of bij een extra oproep.');
        }
        if (!empty($this->getSubscriptionId()) && !empty($this->getCallId())) {
            throw new Exception('Een factuur hoort bij een abonnement óf bij een extra oproep, niet bij allebei.');
        }

        $conn = Db::getConnection();
        $query = $conn->prepare('INSERT INTO invoices (subscription_id, call_id, amount, invoice_date, payment_method, paid_at) VALUES (:subscription_id, :call_id, :amount, :invoice_date, :payment_method, :paid_at)');
        $query->bindValue(':subscription_id', $this->getSubscriptionId());
        $query->bindValue(':call_id', $this->getCallId());
        $query->bindValue(':amount', $this->getAmount());
        $query->bindValue(':invoice_date', $this->getInvoiceDate());
        $query->bindValue(':payment_method', $this->getPaymentMethod());
        // paid_at blijft leeg (NULL) zolang er niet betaald is
        $query->bindValue(':paid_at', $this->getPaidAt());
        $result = $query->execute();

        // lastInsertId() geeft de id die de database net gemaakt heeft
        $this->setId($conn->lastInsertId());
        return $result;
    }

    // De uiterste betaaldatum: 30 dagen na de factuurdatum, zoals in de database: 2026-04-13
    public static function getDueDate($invoiceDate)
    {
        return date('Y-m-d', strtotime($invoiceDate . ' +30 days'));
    }

    // Haalt de factuur van een abonnement op, of false
    public static function getBySubscriptionId($subscriptionId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM invoices WHERE subscription_id = :subscription_id');
        $statement->bindValue(':subscription_id', $subscriptionId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Haalt één factuur op, maar alleen als ze van deze klant is, anders false.
    // Een factuur voor een extra oproep hoort via die oproep bij een abonnement, vandaar de LEFT JOIN met calls.
    public static function getForCustomer($invoiceId, $customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT invoices.* FROM invoices
            LEFT JOIN calls ON calls.call_id = invoices.call_id
            INNER JOIN subscriptions ON subscriptions.subscription_id = invoices.subscription_id OR subscriptions.subscription_id = calls.subscription_id
            INNER JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id
            WHERE invoices.invoice_id = :invoice_id AND vehicles.customer_id = :customer_id');
        $statement->bindValue(':invoice_id', $invoiceId);
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Een abonnementsfactuur samen met de periode en de nummerplaat (voor account-aangemaakt.php), of false
    public static function getWithSubscription($invoiceId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT invoices.*, subscriptions.start_date, subscriptions.end_date, vehicles.license_plate FROM invoices
            INNER JOIN subscriptions ON subscriptions.subscription_id = invoices.subscription_id
            INNER JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id
            WHERE invoices.invoice_id = :invoice_id');
        $statement->bindValue(':invoice_id', $invoiceId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Zet de factuur op betaald. Roep eerst setId() op.
    public function markPaid()
    {
        $conn = Db::getConnection();
        // "paid_at IS NULL": een factuur die al betaald is, houdt haar eerste betaaldatum
        $statement = $conn->prepare('UPDATE invoices SET paid_at = :paid_at WHERE invoice_id = :invoice_id AND paid_at IS NULL');
        $statement->bindValue(':paid_at', date('Y-m-d H:i:s'));
        $statement->bindValue(':invoice_id', $this->getId());
        $statement->execute();

        // rowCount() telt de gewijzigde rijen: 0 betekent dat ze al betaald was
        if ($statement->rowCount() === 0) {
            throw new Exception('Deze factuur is al betaald.');
        }
        return true;
    }

    // 'paid', 'open' of 'overdue' (te laat) voor een rij uit de database.
    // Te laat vanaf de dag na de uiterste betaaldatum (PRD Facturen en betaling).
    public static function getStatus($invoice)
    {
        if ($invoice['paid_at'] !== null) {
            return 'paid';
        }
        if (date('Y-m-d') > Invoice::getDueDate($invoice['invoice_date'])) {
            return 'overdue';
        }
        return 'open';
    }

    // Alle facturen van één voertuig, nieuwste eerst: die van de abonnementen en die van de extra oproepen
    public static function getByVehicleId($vehicleId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT invoices.*, subscriptions.start_date, subscriptions.end_date FROM invoices
            LEFT JOIN calls ON calls.call_id = invoices.call_id
            INNER JOIN subscriptions ON subscriptions.subscription_id = invoices.subscription_id OR subscriptions.subscription_id = calls.subscription_id
            WHERE subscriptions.vehicle_id = :vehicle_id
            ORDER BY invoices.invoice_date DESC, invoices.invoice_id DESC');
        $statement->bindValue(':vehicle_id', $vehicleId);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // De oudste factuur van deze klant die te laat is, of false. Dan kan de klant geen oproep doen.
    public static function getOldestOverdue($customerId)
    {
        foreach (Invoice::getUnpaidByCustomerId($customerId) as $invoice) {
            if (Invoice::getStatus($invoice) === 'overdue') {
                return $invoice;
            }
        }
        return false;
    }

    // De oudste open factuur die nog niet te laat is, of false
    public static function getOldestOpen($customerId)
    {
        foreach (Invoice::getUnpaidByCustomerId($customerId) as $invoice) {
            if (Invoice::getStatus($invoice) === 'open') {
                return $invoice;
            }
        }
        return false;
    }

    // De onbetaalde facturen van deze klant, oudste eerst
    private static function getUnpaidByCustomerId($customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT invoices.* FROM invoices
            LEFT JOIN calls ON calls.call_id = invoices.call_id
            INNER JOIN subscriptions ON subscriptions.subscription_id = invoices.subscription_id OR subscriptions.subscription_id = calls.subscription_id
            INNER JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id
            WHERE vehicles.customer_id = :customer_id AND invoices.paid_at IS NULL
            ORDER BY invoices.invoice_date, invoices.invoice_id');
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // ---- Toegevoegd door Admin (AD3, #87) ----

    // Tekst en badge-klasse per code van getStatus(). klant/abonnement.php en de adminpagina's gebruiken ze allebei,
    // zodat de klant en de admin dezelfde woorden zien.
    public static function getStatusDisplay()
    {
        return [
            'paid' => ['label' => 'Betaald', 'badge' => 'betaald'],
            'open' => ['label' => 'Openstaand', 'badge' => 'openstaand'],
            'overdue' => ['label' => 'Te laat', 'badge' => 'te-laat'],
        ];
    }

    // De slechtste status van een lijst facturen: 'overdue' als er één te laat is, anders 'open' als er één openstaat,
    // anders 'paid'. Zonder facturen: 'paid' (er moet niets betaald worden).
    public static function getWorstStatus($invoices)
    {
        $worstStatus = 'paid';
        foreach ($invoices as $invoice) {
            $status = Invoice::getStatus($invoice);
            if ($status === 'overdue') {
                return 'overdue';
            }
            if ($status === 'open') {
                $worstStatus = 'open';
            }
        }
        return $worstStatus;
    }

    // De betaalmelding op het klantendashboard (PRD Facturen en betaling, ALG6 #64), of null.
    // Een te late factuur gaat voor een open factuur. Met een lopende oproep (1 voertuig) geen melding boven de oproep.
    public static function getPaymentNotice($overdueInvoice, $openInvoice, $hasRunningCall)
    {
        if ($hasRunningCall) {
            return null;
        }

        if ($overdueInvoice) {
            $amount = Format::money(Price::withVat($overdueInvoice['amount']));
            return ['type' => 'warning', 'invoiceId' => $overdueInvoice['invoice_id'], 'text' => 'Je factuur van ' . $amount . ' is niet op tijd betaald. Betaal ze eerst, daarna kun je weer pech melden.'];
        }

        if ($openInvoice) {
            $amount = Format::money(Price::withVat($openInvoice['amount']));
            $dueDate = Format::date(Invoice::getDueDate($openInvoice['invoice_date']));
            return ['type' => 'info', 'invoiceId' => $openInvoice['invoice_id'], 'text' => 'Je factuur van ' . $amount . ' staat nog open. Betaal ze ten laatste op ' . $dueDate . '.'];
        }

        return null;
    }
}
