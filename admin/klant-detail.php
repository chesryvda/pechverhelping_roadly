<?php
// Nepdata van één klant: later haalt een klasse de klant op via klant-detail.php?id=...
// De velden volgen wat de klant invult bij de registratie (Figma K01–K03) en ziet bij Abonnement (K11).
$customerName = 'Sofie Peeters';

$customerSections = [
    [
        'title' => 'Gegevens',
        'fields' => [
            ['label' => 'Voornaam', 'value' => 'Sofie'],
            ['label' => 'Familienaam', 'value' => 'Peeters'],
            ['label' => 'E-mail', 'value' => 'sofie.peeters@telenet.be'],
            ['label' => 'Telefoonnummer', 'value' => '0478 12 34 56'],
            ['label' => 'Geboortedatum', 'value' => '14/07/2005'],
        ],
    ],
    [
        'title' => 'Adres',
        'fields' => [
            ['label' => 'Straat', 'value' => 'Kerkstraat'],
            ['label' => 'Huisnummer', 'value' => '12'],
            ['label' => 'Postcode', 'value' => '9052'],
            ['label' => 'Gemeente', 'value' => 'Zwijnaarde'],
            ['label' => 'Provincie', 'value' => 'Oost-Vlaanderen'],
            ['label' => 'Land', 'value' => 'België'],
        ],
    ],
    [
        'title' => 'Abonnement',
        'fields' => [
            ['label' => 'Type abonnement', 'value' => 'Roadly Basis'],
            ['label' => 'Periode', 'value' => '14/03/2026 tot 13/03/2027'],
            ['label' => 'Prijs', 'value' => "€\u{00A0}242,00 per jaar"],
            ['label' => 'Oproepen', 'value' => '2 van 3 gebruikt'],
            ['label' => 'Automatische verlenging', 'value' => 'Aan'],
            ['label' => 'Betaalwijze', 'value' => 'Met factuur'],
            ['label' => 'Betaling', 'value' => 'Betaald'],
        ],
    ],
    [
        'title' => 'Voertuig',
        'fields' => [
            ['label' => 'Nummerplaat', 'value' => '1-ABC-234'],
            ['label' => 'Type voertuig', 'value' => 'Personenwagen'],
            ['label' => 'Bouwjaar', 'value' => '2019'],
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
    <!-- Plaats voor de include van de navigatie (appbalk, topnavigatie en tabbalk) -->

    <main class="wrapper admin-page admin-page--narrow">
        <h1><?php echo htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8'); ?></h1>

        <?php foreach ($customerSections as $section): ?>
            <section class="admin-page__section">
                <h2><?php echo htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8'); ?></h2>

                <?php foreach ($section['fields'] as $field): ?>
                    <!-- Invoerveld "<?php echo htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8'); ?>" met de waarde uit $field['value'], disabled (bouwt teamgenoot) -->
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>

        <a href="klanten.php" class="button button--secondary">Terug naar klanten</a>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
