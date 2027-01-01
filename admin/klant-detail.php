<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Customer;
use Roadly\Models\Vehicle;
use Roadly\Models\Subscription;
use Roadly\Models\Invoice;
use Roadly\Models\Call;
use Roadly\Format;
use Roadly\Price;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Alleen een aangemelde admin, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// De klant komt uit de link: klant-detail.php?id=… (de kolom customers.customer_id)
$customerId = 0;
if (isset($_GET['id']) && ctype_digit($_GET['id'])) {
    $customerId = (int)$_GET['id'];
}
$customer = Customer::getById($customerId);
if (!$customer) {
    include __DIR__ . '/fout.php';
    exit;
}
$vehicles = Vehicle::getByCustomerId($customerId);

// Alle facturen van deze klant: die van zijn auto's (abonnementen en extra oproepen)
$customerInvoices = [];
foreach ($vehicles as $vehicle) {
    foreach (Invoice::getByVehicleId($vehicle['vehicle_id']) as $invoice) {
        $invoice['license_plate'] = $vehicle['license_plate'];
        $customerInvoices[$invoice['invoice_id']] = $invoice;
    }
}

// "Markeer als betaald" (A-11): alleen voor een factuur van deze klant
$error = '';
if (!empty($_POST)) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }
        if (!isset($_POST['invoice_id']) || !array_key_exists($_POST['invoice_id'], $customerInvoices)) {
            throw new Exception('Deze factuur hoort niet bij deze klant.');
        }

        $invoiceToMark = new Invoice();
        $invoiceToMark->setId($_POST['invoice_id']);
        $invoiceToMark->markPaid();

        // Eenmalige melding na de redirect (AGENTS.md): de datum van de factuur
        $_SESSION['invoice_paid'] = Format::date($customerInvoices[$_POST['invoice_id']]['invoice_date']);
        header('Location: klant-detail.php?id=' . $customerId);
        exit;
    } catch (PDOException $e) {
        $error = 'De factuur kon niet worden aangepast. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$paidInvoiceDate = '';
if (isset($_SESSION['invoice_paid'])) {
    $paidInvoiceDate = $_SESSION['invoice_paid'];
    unset($_SESSION['invoice_paid']);
}

$customerName = $customer['first_name'] . ' ' . $customer['last_name'];

// De velden volgen wat de klant invult bij de registratie (Figma K01–K03) en ziet bij Abonnement (K11).
// Elke rij heeft 1 veld, of 2 velden naast elkaar zoals in de registratie (small = smal veld, bv. huisnummer).
$customerSections = [
    [
        'title' => 'Gegevens',
        'rows' => [
            ['stackMobile' => true, 'fields' => [
                ['id' => 'first-name', 'label' => 'Voornaam', 'value' => $customer['first_name']],
                ['id' => 'last-name', 'label' => 'Familienaam', 'value' => $customer['last_name']],
            ]],
            ['fields' => [['id' => 'email', 'label' => 'E-mail', 'value' => $customer['email']]]],
            ['fields' => [['id' => 'phone', 'label' => 'Telefoonnummer', 'value' => $customer['phone']]]],
            ['fields' => [['id' => 'birth-date', 'label' => 'Geboortedatum', 'value' => Format::date($customer['birth_date'])]]],
        ],
    ],
    [
        'title' => 'Adres',
        'rows' => [
            ['fields' => [
                ['id' => 'street', 'label' => 'Straat', 'value' => $customer['street']],
                ['id' => 'house-number', 'label' => 'Huisnummer', 'value' => $customer['house_number'], 'small' => true],
            ]],
            ['fields' => [
                ['id' => 'postal-code', 'label' => 'Postcode', 'value' => $customer['postal_code']],
                ['id' => 'city', 'label' => 'Gemeente', 'value' => $customer['city']],
            ]],
            ['fields' => [['id' => 'country', 'label' => 'Land', 'value' => $customer['country']]]],
        ],
    ],
];

// Een klant heeft max. 2 voertuigen, elk met een eigen abonnement: 1 sectie per voertuig.
// De id's krijgen het nummer van het voertuig, zodat elk id maar één keer op de pagina staat.
$vehicleTypes = Vehicle::getVehicleTypes();
foreach ($vehicles as $vehicle) {
    $number = $vehicle['vehicle_id'];
    $rows = [
        ['fields' => [['id' => 'license-plate-' . $number, 'label' => 'Nummerplaat', 'value' => $vehicle['license_plate']]]],
        ['fields' => [['id' => 'vehicle-type-' . $number, 'label' => 'Type voertuig', 'value' => $vehicleTypes[$vehicle['vehicle_type']]]]],
        ['fields' => [['id' => 'build-year-' . $number, 'label' => 'Bouwjaar', 'value' => $vehicle['build_year']]]],
    ];

    $subscription = Vehicle::getLastSubscription($vehicle['vehicle_id']);
    $renewalText = '';
    if ($subscription) {
        // Wat de klant zelf over het einde van zijn abonnement ziet (KA4, Arno), in plaats van "Automatische verlenging"
        $renewal = Subscription::getRenewalNotice($vehicle['vehicle_id']);
        $renewalText = 'Verlenging: loopt tot ' . Format::date($subscription['end_date']);
        if ($renewal['text'] !== '') {
            $renewalText = 'Verlenging: ' . $renewal['text'];
        }

        $rows[] = ['fields' => [['id' => 'plan-' . $number, 'label' => 'Type abonnement', 'value' => 'Roadly Basis']]];
        $rows[] = ['fields' => [['id' => 'period-' . $number, 'label' => 'Periode', 'value' => Format::date($subscription['start_date']) . ' tot ' . Format::date($subscription['end_date'])]]];
        $rows[] = ['fields' => [['id' => 'price-' . $number, 'label' => 'Prijs', 'value' => Format::money(Price::withVat($subscription['price'])) . ' per jaar']]];
        $rows[] = ['fields' => [['id' => 'calls-' . $number, 'label' => 'Oproepen', 'value' => Call::getUsageText($subscription['subscription_id']) . ' gebruikt']]];
    }

    // De verlenging is een zin en past niet in één veld: ze staat als uitleg onder de velden van het voertuig
    $customerSections[] = ['title' => 'Voertuig ' . $vehicle['license_plate'], 'rows' => $rows, 'note' => $renewalText];
}

// De facturen, nieuwste eerst. invoiceId is de kolom invoices.invoice_id.
// Bedragen incl. btw, zoals de klant ze betaalt. De betaalstatus komt uit Invoice::getStatus().
$statusDisplay = Invoice::getStatusDisplay();
$paymentMethods = Invoice::getPaymentMethods();
$invoices = [];
foreach ($customerInvoices as $invoice) {
    $description = 'Abonnement ' . $invoice['license_plate'];
    if ($invoice['call_id'] !== null) {
        $description = 'Extra oproep ' . $invoice['license_plate'];
    }
    $status = Invoice::getStatus($invoice);

    $invoices[] = [
        'invoiceId' => $invoice['invoice_id'],
        'sortDate' => $invoice['invoice_date'],
        'date' => Format::date($invoice['invoice_date']),
        'description' => $description,
        'amount' => Format::money(Price::withVat($invoice['amount'])),
        'paymentMethod' => $paymentMethods[$invoice['payment_method']],
        'payment' => $statusDisplay[$status]['label'],
        'badge' => $statusDisplay[$status]['badge'],
    ];
}
usort($invoices, function ($first, $second) {
    return strcmp($second['sortDate'], $first['sortDate']);
});
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin klant <?php echo htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="customer-title">
            <h1 id="customer-title"><?php echo htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8'); ?></h1>
            <p class="note">Alleen lezen. Gegevens aanpassen kan nog niet vanuit dit scherm.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($paidInvoiceDate !== ''): ?>
                <div class="alert alert--success" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                    <p class="alert__text">Factuur van <?php echo htmlspecialchars($paidInvoiceDate, ENT_QUOTES, 'UTF-8'); ?> gemarkeerd als betaald.</p>
                </div>
            <?php endif; ?>

            <div class="form__fields form__fields--compact">
                <?php foreach ($customerSections as $section): ?>
                    <h2><?php echo htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8'); ?></h2>

                    <?php foreach ($section['rows'] as $row): ?>
                        <?php if (count($row['fields']) > 1): ?>
                            <div class="form__row<?php if (!empty($row['stackMobile'])) echo ' form__row--stack-mobile'; ?>">
                        <?php endif; ?>

                        <?php foreach ($row['fields'] as $field): ?>
                            <div class="input<?php if (!empty($field['small'])) echo ' form__field-small'; ?>">
                                <label class="input__label" for="<?php echo htmlspecialchars($field['id'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8'); ?></label>
                                <div class="input__box input__box--disabled">
                                    <input class="input__control" id="<?php echo htmlspecialchars($field['id'], ENT_QUOTES, 'UTF-8'); ?>" type="text" value="<?php echo htmlspecialchars($field['value'], ENT_QUOTES, 'UTF-8'); ?>" disabled>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if (count($row['fields']) > 1): ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <?php if (!empty($section['note'])): ?>
                        <p class="note note--small"><?php echo htmlspecialchars($section['note'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <h2>Facturen</h2>

            <?php if (empty($invoices)): ?>
                <p class="note">Deze klant heeft nog geen facturen.</p>
            <?php endif; ?>

            <?php foreach ($invoices as $invoice): ?>
                <article class="card" aria-labelledby="invoice-<?php echo htmlspecialchars($invoice['invoiceId'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="card__header">
                        <h3 class="card__title" id="invoice-<?php echo htmlspecialchars($invoice['invoiceId'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($invoice['description'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <span class="badge badge--<?php echo htmlspecialchars($invoice['badge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($invoice['payment'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>

                    <dl class="summary summary--plain">
                        <div class="summary__row">
                            <dt class="summary__label">Factuurdatum</dt>
                            <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars($invoice['date'], ENT_QUOTES, 'UTF-8'); ?></dd>
                        </div>
                        <div class="summary__row">
                            <dt class="summary__label">Bedrag incl. btw</dt>
                            <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars($invoice['amount'], ENT_QUOTES, 'UTF-8'); ?></dd>
                        </div>
                        <div class="summary__row">
                            <dt class="summary__label">Betaalwijze</dt>
                            <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars($invoice['paymentMethod'], ENT_QUOTES, 'UTF-8'); ?></dd>
                        </div>
                    </dl>

                    <?php if ($invoice['badge'] !== 'betaald'): ?>
                        <form action="klant-detail.php?id=<?php echo htmlspecialchars($customerId, ENT_QUOTES, 'UTF-8'); ?>" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="invoice_id" value="<?php echo htmlspecialchars($invoice['invoiceId'], ENT_QUOTES, 'UTF-8'); ?>">
                            <button class="button button--secondary" type="submit" name="action" value="mark-paid">Markeer als betaald</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>

            <a class="button button--secondary form__button" href="klanten.php">Terug naar klanten</a>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
