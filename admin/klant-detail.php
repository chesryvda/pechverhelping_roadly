<?php
require_once __DIR__ . '/../bootstrap.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata van één klant: later haalt een klasse de klant op via klant-detail.php?id=...
// De velden volgen wat de klant invult bij de registratie (Figma K01–K03) en ziet bij Abonnement (K11).
// Elke rij heeft 1 veld, of 2 velden naast elkaar zoals in de registratie (small = smal veld, bv. huisnummer).
// Een klant heeft max. 2 voertuigen, elk met een eigen abonnement: 1 sectie per voertuig.
// De id's krijgen het nummer van het voertuig, zodat elk id maar één keer op de pagina staat.
$customerName = 'Sofie Peeters';

// Toestand van de pagina: later bepaalt PHP dit na een klik op "Markeer als betaald"
$customerState = 'overzicht';
// $customerState = 'factuur-betaald'; // Haal // weg om de melding na "Markeer als betaald" te zien

$customerSections = [
    [
        'title' => 'Gegevens',
        'rows' => [
            ['stackMobile' => true, 'fields' => [
                ['id' => 'first-name', 'label' => 'Voornaam', 'value' => 'Sofie'],
                ['id' => 'last-name', 'label' => 'Familienaam', 'value' => 'Peeters'],
            ]],
            ['fields' => [['id' => 'email', 'label' => 'E-mail', 'value' => 'sofie.peeters@telenet.be']]],
            ['fields' => [['id' => 'phone', 'label' => 'Telefoonnummer', 'value' => '0478 12 34 56']]],
            ['fields' => [['id' => 'birth-date', 'label' => 'Geboortedatum', 'value' => '14/07/2005']]],
        ],
    ],
    [
        'title' => 'Adres',
        'rows' => [
            ['fields' => [
                ['id' => 'street', 'label' => 'Straat', 'value' => 'Kerkstraat'],
                ['id' => 'house-number', 'label' => 'Huisnummer', 'value' => '12', 'small' => true],
            ]],
            ['fields' => [
                ['id' => 'postal-code', 'label' => 'Postcode', 'value' => '9052'],
                ['id' => 'city', 'label' => 'Gemeente', 'value' => 'Zwijnaarde'],
            ]],
            ['fields' => [['id' => 'country', 'label' => 'Land', 'value' => 'België']]],
        ],
    ],
    [
        'title' => 'Voertuig 1-ABC-234',
        'rows' => [
            ['fields' => [['id' => 'license-plate-1', 'label' => 'Nummerplaat', 'value' => '1-ABC-234']]],
            ['fields' => [['id' => 'vehicle-type-1', 'label' => 'Type voertuig', 'value' => 'Personenwagen']]],
            ['fields' => [['id' => 'build-year-1', 'label' => 'Bouwjaar', 'value' => '2019']]],
            ['fields' => [['id' => 'plan-1', 'label' => 'Type abonnement', 'value' => 'Roadly Basis']]],
            ['fields' => [['id' => 'period-1', 'label' => 'Periode', 'value' => '14/03/2026 tot 13/03/2027']]],
            ['fields' => [['id' => 'price-1', 'label' => 'Prijs', 'value' => "€\u{00A0}242,00 per jaar"]]],
            ['fields' => [['id' => 'calls-1', 'label' => 'Oproepen', 'value' => '2 van 3 gebruikt']]],
            ['fields' => [['id' => 'renewal-1', 'label' => 'Automatische verlenging', 'value' => 'Aan']]],
        ],
    ],
    [
        'title' => 'Voertuig 2-SPX-118',
        'rows' => [
            ['fields' => [['id' => 'license-plate-2', 'label' => 'Nummerplaat', 'value' => '2-SPX-118']]],
            ['fields' => [['id' => 'vehicle-type-2', 'label' => 'Type voertuig', 'value' => 'Personenwagen']]],
            ['fields' => [['id' => 'build-year-2', 'label' => 'Bouwjaar', 'value' => '2021']]],
            ['fields' => [['id' => 'plan-2', 'label' => 'Type abonnement', 'value' => 'Roadly Basis']]],
            ['fields' => [['id' => 'period-2', 'label' => 'Periode', 'value' => '26/11/2026 tot 25/11/2027']]],
            // 170 euro + btw: korting, want het abonnement van 1-ABC-234 (200 euro) was actief bij het afsluiten
            ['fields' => [['id' => 'price-2', 'label' => 'Prijs', 'value' => "€\u{00A0}205,70 per jaar"]]],
            ['fields' => [['id' => 'calls-2', 'label' => 'Oproepen', 'value' => '0 van 3 gebruikt']]],
            ['fields' => [['id' => 'renewal-2', 'label' => 'Automatische verlenging', 'value' => 'Aan']]],
        ],
    ],
];

// Nepdata: facturen van deze klant. invoiceId is de kolom invoices.invoice_id.
// Bedragen incl. btw, zoals de klant ze betaalt. De betaalstatus berekent de klasse later uit paid_at en invoice_date.
$invoices = [
    ['invoiceId' => 58, 'date' => '14/03/2026', 'description' => 'Abonnement 1-ABC-234', 'amount' => "€\u{00A0}242,00", 'paymentMethod' => 'Met factuur', 'payment' => 'Betaald', 'badge' => 'betaald'],
    ['invoiceId' => 171, 'date' => '26/11/2026', 'description' => 'Abonnement 2-SPX-118', 'amount' => "€\u{00A0}205,70", 'paymentMethod' => 'Met factuur', 'payment' => 'Openstaand', 'badge' => 'openstaand'],
];

// Na "Markeer als betaald": de factuur staat op Betaald en bovenaan komt een melding
$paidInvoiceDate = '';
if ($customerState === 'factuur-betaald') {
    $invoices[1]['payment'] = 'Betaald';
    $invoices[1]['badge'] = 'betaald';
    $paidInvoiceDate = $invoices[1]['date'];
}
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
                <?php endforeach; ?>
            </div>

            <h2>Facturen</h2>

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
                        <!-- Verwerkt nog niets: later vult de klasse paid_at in -->
                        <form action="klant-detail.php" method="post">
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
