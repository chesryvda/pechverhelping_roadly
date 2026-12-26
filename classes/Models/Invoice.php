<?php
namespace Roadly\Models;

use Roadly\Db;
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
        $query = $conn->prepare('INSERT INTO invoices (subscription_id, call_id, amount, invoice_date, payment_method) VALUES (:subscription_id, :call_id, :amount, :invoice_date, :payment_method)');
        $query->bindValue(':subscription_id', $this->getSubscriptionId());
        $query->bindValue(':call_id', $this->getCallId());
        $query->bindValue(':amount', $this->getAmount());
        $query->bindValue(':invoice_date', $this->getInvoiceDate());
        $query->bindValue(':payment_method', $this->getPaymentMethod());
        return $query->execute();
    }
}
