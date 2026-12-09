<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../classes/Models/Helper.php';

// Tijdelijk: later uit de sessie na het aanmelden (G-01)
$helperId = 1;

// De klasse Helper haalt het profiel uit de database, met dezelfde sleutels als de vroegere nepdata
$helperModel = new Helper();
$helper = $helperModel->getProfile($helperId);

// Bestaat deze pechverhelper niet, dan tonen we de foutpagina (404) en stoppen we hier
if ($helper === null) {
    include __DIR__ . '/fout.php';
    exit;
}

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
