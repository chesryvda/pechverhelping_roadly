<?php
require_once __DIR__ . '/../bootstrap.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata van één pechverhelper: later haalt een klasse de pechverhelper op via pechverhelper-detail.php?id=...
// De velden volgen Figma: A06 Pechverhelper toevoegen, V08 Profiel en V04 Inbox (beschikbaarheid).
// Status: offline, beschikbaar of pauze (helpers.shift_status), of op oproep (berekend: actieve oproep).
// Voertuigtypes komen uit helper_vehicle_types, weigeringen deze week uit call_offers (maandag tot zondag).
// Elke rij heeft 1 veld, of 2 velden naast elkaar zoals in de registratie.
$helperName = 'Kevin Claes';

$helperSections = [
    [
        'title' => 'Gegevens',
        'rows' => [
            ['stackMobile' => true, 'fields' => [
                ['id' => 'first-name', 'label' => 'Voornaam', 'value' => 'Kevin'],
                ['id' => 'last-name', 'label' => 'Familienaam', 'value' => 'Claes'],
            ]],
            ['fields' => [['id' => 'employee-number', 'label' => 'Personeelsnummer', 'value' => 'V-0142']]],
            ['fields' => [['id' => 'email', 'label' => 'Bedrijfs-e-mail', 'value' => 'kevin.claes@roadly.be']]],
            ['fields' => [['id' => 'phone', 'label' => 'Bedrijfstelefoon', 'value' => '09 123 45 67']]],
        ],
    ],
    [
        'title' => 'Werk',
        'rows' => [
            ['fields' => [['id' => 'region', 'label' => 'Werkregio (postcode)', 'value' => '9000']]],
            ['fields' => [['id' => 'account', 'label' => 'Account', 'value' => 'Actief']]],
            ['fields' => [['id' => 'status', 'label' => 'Status', 'value' => 'Op oproep']]],
            ['fields' => [['id' => 'vehicle-types', 'label' => 'Voertuigtypes', 'value' => 'Personenwagen, Bestelwagen']]],
            ['fields' => [['id' => 'handled-calls', 'label' => 'Afgehandelde oproepen', 'value' => '87']]],
            ['fields' => [['id' => 'refusals-this-week', 'label' => 'Weigeringen deze week', 'value' => '1 van 3']]],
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
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="helper-title">
            <h1 id="helper-title"><?php echo htmlspecialchars($helperName, ENT_QUOTES, 'UTF-8'); ?></h1>
            <p class="note">Alleen lezen. Gegevens aanpassen kan nog niet vanuit dit scherm.</p>

            <div class="form__fields form__fields--compact">
                <?php foreach ($helperSections as $section): ?>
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

            <a class="button button--secondary form__button" href="pechverhelpers.php">Terug naar pechverhelpers</a>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
