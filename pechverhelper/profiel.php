<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later haalt een klasse de gegevens van de aangemelde pechverhelper uit de database.
$helper = [
    'name' => 'Kevin Claes',
    'account' => 'Actief',
    'accountBadge' => 'actief',
    'details' => [
        'Personeelsnummer' => 'V-0142',
        'Bedrijfs-e-mail' => 'kevin.claes@roadly.be',
        'Bedrijfstelefoon' => '09 123 45 67',
        'Werkregio' => '9000',
    ],
    // Uit helper_vehicle_types: de voertuigtypes die hij kan vervoeren
    'vehicleTypes' => ['personenwagen', 'bestelwagen'],
];

// Codes zoals vehicle_types.vehicle_type in database/schema.sql
$vehicleTypeLabels = [
    'motorfiets' => 'Motorfiets',
    'personenwagen' => 'Personenwagen',
    'bestelwagen' => 'Bestelwagen',
    'camper' => 'Camper',
];

// De codes worden labels, bv. "Personenwagen, Bestelwagen", als extra rij in de lijst
$vehicleTypeNames = [];

foreach ($helper['vehicleTypes'] as $vehicleType) {
    $vehicleTypeNames[] = $vehicleTypeLabels[$vehicleType];
}

$helper['details']['Voertuigtypes'] = implode(', ', $vehicleTypeNames);
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Je profiel</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact">
            <h1>Je profiel</h1>

            <section class="card">
                <div class="card__header">
                    <h2 class="card__title"><?php echo htmlspecialchars($helper['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                    <span class="badge badge--<?php echo htmlspecialchars($helper['accountBadge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($helper['account'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <dl class="summary">
                    <?php foreach ($helper['details'] as $label => $value): ?>
                        <div class="summary__row">
                            <dt class="summary__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></dt>
                            <dd class="summary__value"><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>

            <a class="button button--secondary button--large" href="gegevens-aanpassen.php">Gegevens aanpassen</a>

            <form action="profiel.php" method="post">
                <button class="button button--tertiary" type="submit" name="action" value="logout">Afmelden</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
