<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata van één klant: later haalt een klasse de klant op via klant-detail.php?id=...
// De velden volgen wat de klant invult bij de registratie (Figma K01–K03) en ziet bij Abonnement (K11).
// Elke rij heeft 1 veld, of 2 velden naast elkaar zoals in de registratie (small = smal veld, bv. huisnummer).
$customerName = 'Sofie Peeters';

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
            ['fields' => [['id' => 'province', 'label' => 'Provincie', 'value' => 'Oost-Vlaanderen']]],
            ['fields' => [['id' => 'country', 'label' => 'Land', 'value' => 'België']]],
        ],
    ],
    [
        'title' => 'Abonnement',
        'rows' => [
            ['fields' => [['id' => 'plan', 'label' => 'Type abonnement', 'value' => 'Roadly Basis']]],
            ['fields' => [['id' => 'period', 'label' => 'Periode', 'value' => '14/03/2026 tot 13/03/2027']]],
            ['fields' => [['id' => 'price', 'label' => 'Prijs', 'value' => "€\u{00A0}242,00 per jaar"]]],
            ['fields' => [['id' => 'calls', 'label' => 'Oproepen', 'value' => '2 van 3 gebruikt']]],
            ['fields' => [['id' => 'renewal', 'label' => 'Automatische verlenging', 'value' => 'Aan']]],
            ['fields' => [['id' => 'payment-method', 'label' => 'Betaalwijze', 'value' => 'Met factuur']]],
            ['fields' => [['id' => 'payment', 'label' => 'Betaling', 'value' => 'Betaald']]],
        ],
    ],
    [
        'title' => 'Voertuig',
        'rows' => [
            ['fields' => [['id' => 'license-plate', 'label' => 'Nummerplaat', 'value' => '1-ABC-234']]],
            ['fields' => [['id' => 'vehicle-type', 'label' => 'Type voertuig', 'value' => 'Personenwagen']]],
            ['fields' => [['id' => 'build-year', 'label' => 'Bouwjaar', 'value' => '2019']]],
        ],
    ],
];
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

            <a class="button button--secondary form__button" href="klanten.php">Terug naar klanten</a>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
