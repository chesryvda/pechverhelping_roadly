<?php
namespace Roadly\Models;

use Roadly\Db;
use Roadly\Price;
use PDO;

// De cijfers van het financieel dashboard van de admin (AD5, PRD A2 en §4). Alles excl. btw.
// - Inkomsten = gefactureerde abonnementen + extra oproepen, geteld op de factuurdatum (ook als ze nog niet betaald zijn).
// - Kosten = Price::getCallCost() per oproep met status opgelost of garage.
// - Een oproep telt in de periode van de dag waarop ze gedaan werd (calls.created_at).
// Een periode is 'jaar' (dit jaar), 'maand' (deze maand) of 'alles'.
class Report
{
    // De periodes voor de filter: code => label
    public static function getPeriods()
    {
        return [
            'jaar' => 'Dit jaar',
            'maand' => 'Deze maand',
            'alles' => 'Alles',
        ];
    }

    // De eerste dag van de periode. Voor 'alles' een datum ver in het verleden, zodat elke query dezelfde vorm heeft.
    public static function getPeriodStart($period)
    {
        if ($period === 'jaar') {
            return date('Y') . '-01-01';
        }
        if ($period === 'maand') {
            return date('Y-m') . '-01';
        }
        return '1970-01-01';
    }

    // De inkomsten in de periode: aantal en totaal van de facturen voor abonnementen en voor extra oproepen
    public static function getIncome($period)
    {
        $conn = Db::getConnection();

        $statement = $conn->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(amount), 0) AS amount FROM invoices WHERE subscription_id IS NOT NULL AND invoice_date >= :start');
        $statement->bindValue(':start', Report::getPeriodStart($period));
        $statement->execute();
        $subscriptions = $statement->fetch(PDO::FETCH_ASSOC);

        $statement = $conn->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(amount), 0) AS amount FROM invoices WHERE call_id IS NOT NULL AND invoice_date >= :start');
        $statement->bindValue(':start', Report::getPeriodStart($period));
        $statement->execute();
        $extraCalls = $statement->fetch(PDO::FETCH_ASSOC);

        return [
            'subscription_count' => $subscriptions['total'],
            'subscription_total' => $subscriptions['amount'],
            'extra_call_count' => $extraCalls['total'],
            'extra_call_total' => $extraCalls['amount'],
        ];
    }

    // Het aantal afgehandelde oproepen (opgelost of garage) in de periode: die kosten Roadly elk Price::getCallCost()
    public static function countHandledCalls($period)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT COUNT(*) AS total FROM calls WHERE status IN ('opgelost', 'garage') AND created_at >= :start");
        $statement->bindValue(':start', Report::getPeriodStart($period));
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Het aantal oproepen per status in de periode: status => aantal (een status zonder oproepen ontbreekt)
    public static function countCallsByStatus($period)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT status, COUNT(*) AS total FROM calls WHERE created_at >= :start GROUP BY status');
        $statement->bindValue(':start', Report::getPeriodStart($period));
        $statement->execute();

        $counts = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[$row['status']] = $row['total'];
        }
        return $counts;
    }

    // Klanten met minstens één abonnement dat (deels) in de periode valt (PRD §4: de deler van het gemiddelde)
    public static function countCustomersWithSubscription($period)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT COUNT(DISTINCT vehicles.customer_id) AS total
            FROM subscriptions
            JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id
            WHERE subscriptions.end_date >= :start AND subscriptions.start_date <= CURDATE()');
        $statement->bindValue(':start', Report::getPeriodStart($period));
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Gemiddeld aantal oproepen per klant als tekst, bv. "1,7". Zonder klanten: "0".
    public static function getAverageCallsText($period)
    {
        $customers = Report::countCustomersWithSubscription($period);
        if ($customers == 0) {
            return '0';
        }
        return number_format(Report::countHandledCalls($period) / $customers, 1, ',', '');
    }

    // De winst per klant in de periode, de laagste eerst (verlies bovenaan), hoogstens $limit klanten.
    // Inkomsten van de klant = zijn facturen (abonnementen en extra oproepen); kosten = zijn afgehandelde oproepen.
    public static function getProfitPerCustomer($period, $limit)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT customers.customer_id, customers.first_name, customers.last_name,
                (SELECT COALESCE(SUM(invoices.amount), 0)
                    FROM invoices
                    LEFT JOIN calls ON calls.call_id = invoices.call_id
                    JOIN subscriptions ON subscriptions.subscription_id = invoices.subscription_id OR subscriptions.subscription_id = calls.subscription_id
                    JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id
                    WHERE vehicles.customer_id = customers.customer_id AND invoices.invoice_date >= :start_income) AS income,
                (SELECT COUNT(*)
                    FROM calls
                    JOIN subscriptions ON subscriptions.subscription_id = calls.subscription_id
                    JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id
                    WHERE vehicles.customer_id = customers.customer_id AND calls.status IN ('opgelost', 'garage') AND calls.created_at >= :start_calls) AS handled_calls
            FROM customers");
        $statement->bindValue(':start_income', Report::getPeriodStart($period));
        $statement->bindValue(':start_calls', Report::getPeriodStart($period));
        $statement->execute();

        $customers = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            // Klanten zonder inkomsten en zonder oproepen in deze periode tellen niet mee
            if ($row['income'] == 0 && $row['handled_calls'] == 0) {
                continue;
            }
            $row['profit'] = $row['income'] - $row['handled_calls'] * Price::getCallCost();
            $customers[] = $row;
        }

        // De laagste winst eerst
        usort($customers, function ($first, $second) {
            if ($first['profit'] < $second['profit']) {
                return -1;
            }
            return 1;
        });
        return array_slice($customers, 0, $limit);
    }
}
