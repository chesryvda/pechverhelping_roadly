<?php
// Nepdata van één pechverhelper: later haalt een klasse de verhelper op via pechverhelper-detail.php?id=...
// De velden volgen Figma: A06 Verhelper toevoegen, V08 Profiel, V04 Inbox (beschikbaarheid) en A07b (lopende oproep).
$helperName = 'Kevin Claes';

$helperSections = [
    [
        'title' => 'Gegevens',
        'fields' => [
            ['label' => 'Voornaam', 'value' => 'Kevin'],
            ['label' => 'Familienaam', 'value' => 'Claes'],
            ['label' => 'Personeelsnummer', 'value' => 'V-0142'],
            ['label' => 'Bedrijfs-e-mail', 'value' => 'kevin.claes@roadly.be'],
            ['label' => 'Bedrijfstelefoon', 'value' => '09 123 45 67'],
        ],
    ],
    [
        'title' => 'Werk',
        'fields' => [
            ['label' => 'Werkregio (postcode)', 'value' => '9000'],
            ['label' => 'Account', 'value' => 'Actief'],
            ['label' => 'Beschikbaarheid', 'value' => 'Beschikbaar'],
            ['label' => 'Afgehandelde oproepen', 'value' => '87'],
            ['label' => 'Lopende oproep', 'value' => 'Batterij leeg · 1-ABC-234 (onderweg)'],
        ],
    ],
];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin pechverhelper <?php echo htmlspecialchars($helperName, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de navigatie (appbalk, topnavigatie en tabbalk) -->

    <main class="wrapper admin-page admin-page--narrow">
        <h1><?php echo htmlspecialchars($helperName, ENT_QUOTES, 'UTF-8'); ?></h1>

        <?php foreach ($helperSections as $section): ?>
            <section class="admin-page__section">
                <h2><?php echo htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8'); ?></h2>

                <?php foreach ($section['fields'] as $field): ?>
                    <!-- Invoerveld "<?php echo htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8'); ?>" met de waarde uit $field['value'], disabled (bouwt teamgenoot) -->
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>

        <a href="pechverhelpers.php" class="button button--secondary">Terug naar pechverhelpers</a>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
