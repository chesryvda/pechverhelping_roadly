<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Invoice;
use Roadly\Format;
use Roadly\Price;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: de publieke kop (logo en Aanmelden), zonder menu of tabbalk.
// Na de registratie is de klant nog niet aangemeld: de links van het menu zouden naar de aanmeldpagina sturen.
$headerType = 'public';

// Alleen na het registreren: registratie-betalen.php zette de id van de nieuwe factuur in de sessie
$invoice = false;
if (isset($_SESSION['registration_invoice_id'])) {
    $invoice = Invoice::getWithSubscription($_SESSION['registration_invoice_id']);
    // Eenmalige sessiesleutel: na het tonen weg (AGENTS.md, ALG3 #79)
    unset($_SESSION['registration_invoice_id']);
}
if (!$invoice) {
    header('Location: aanmelden.php');
    exit;
}

$paymentMethod = $invoice['payment_method'];
$subscription = [
    'plan' => 'Roadly Basis',
    'period' => Format::date($invoice['start_date']) . ' tot ' . Format::date($invoice['end_date']),
    'licensePlate' => $invoice['license_plate'],
    'amount' => Format::money(Price::withVat($invoice['amount'])),
    'invoiceDueDate' => Format::date(Invoice::getDueDate($invoice['invoice_date'])),
];

$paidWithInvoice = $paymentMethod === 'invoice';

$summaryRows = [
    'Abonnement' => $subscription['plan'],
    'Periode' => $subscription['period'],
    'Voertuig' => $subscription['licensePlate'],
    // Met een factuur is er nog niets betaald
    ($paidWithInvoice ? 'Te betalen' : 'Betaald') => $subscription['amount'],
];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welkom bij Roadly - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="welcome-title">
            <?php if ($paidWithInvoice): ?>
                <div class="alert alert--info" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                    <p class="alert__text">Je factuur staat klaar op de pagina Abonnement. Je abonnement is al actief.</p>
                </div>
            <?php else: ?>
                <div class="alert alert--success" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                    <p class="alert__text">Betaling ontvangen. Je abonnement is actief.</p>
                </div>
            <?php endif; ?>

            <h1 id="welcome-title">Welkom bij Roadly</h1>

            <?php if ($paidWithInvoice): ?>
                <div class="alert alert--info" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                    <p class="alert__text">Betaal <?php echo htmlspecialchars($subscription['amount'], ENT_QUOTES, 'UTF-8'); ?> voor <?php echo htmlspecialchars($subscription['invoiceDueDate'], ENT_QUOTES, 'UTF-8'); ?>. Daarna kun je geen pech melden tot de factuur betaald is.</p>
                </div>
            <?php endif; ?>

            <dl class="summary summary--outline">
                <?php foreach ($summaryRows as $label => $value): ?>
                    <div class="summary__row">
                        <dt class="summary__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>

            <!-- PRD K1.5: de app vraagt locatietoestemming en legt uit waarom -->
            <section class="card" aria-labelledby="location-title">
                <h2 class="card__title" id="location-title">Sta je locatie toe</h2>
                <p class="card__body">Meld je pech, dan sturen we je locatie naar de pechverhelper. Zonder locatie kan je geen oproep doen.</p>
                <p class="card__text">We gebruiken je locatie alleen als je pech meldt.</p>
                <!-- js/locatie-toestaan.js vraagt de toestemming met navigator.geolocation en toont hieronder of het lukte -->
                <p class="card__text" id="location-status" role="status" hidden></p>
                <button class="button button--secondary" id="location-button" type="button">Locatie toestaan</button>
            </section>

            <a class="button button--primary form__button" href="aanmelden.php">Aanmelden</a>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
    <script src="../js/locatie-toestaan.js"></script>
</body>
</html>
