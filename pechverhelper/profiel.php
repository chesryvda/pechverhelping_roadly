<?php
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Helper;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Alleen een aangemelde pechverhelper, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';

// De aangemelde pechverhelper (ALG2)
$helperId = $_SESSION['user_id'];

$helper = Helper::getById($helperId);

// Bestaat deze pechverhelper niet, dan tonen we de foutpagina (404) en stoppen we hier
if (!$helper) {
    include __DIR__ . '/fout.php';
    exit;
}

// Codes zoals vehicle_types.vehicle_type in database/schema.sql
$vehicleTypeLabels = Helper::getVehicleTypeLabels();

// De codes worden labels, bv. "Personenwagen, Bestelwagen"
$vehicleTypeNames = [];
foreach (Helper::getVehicleTypes($helperId) as $vehicleType) {
    $vehicleTypeNames[] = $vehicleTypeLabels[$vehicleType];
}

// Een personeelsnummer is niet verplicht in de database
$employeeNumber = $helper['employee_number'];
if ($employeeNumber === null) {
    $employeeNumber = '-';
}

// De rijen van de lijst op het profiel: label => waarde
$details = [
    'Personeelsnummer' => $employeeNumber,
    'Bedrijfs-e-mail' => $helper['email'],
    'Bedrijfstelefoon' => $helper['phone'],
    'Voertuigtypes' => implode(', ', $vehicleTypeNames),
];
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
                    <h2 class="card__title"><?php echo htmlspecialchars($helper['first_name'] . ' ' . $helper['last_name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                    <span class="badge badge--<?php echo htmlspecialchars(Helper::getAccountBadge($helper['is_active']), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(Helper::getAccountLabel($helper['is_active']), ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <dl class="summary">
                    <?php foreach ($details as $label => $value): ?>
                        <div class="summary__row">
                            <dt class="summary__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></dt>
                            <dd class="summary__value"><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>

            <a class="button button--secondary button--large" href="gegevens-aanpassen.php">Gegevens aanpassen</a>

            <!-- Afmelden met een POST-formulier en een CSRF-token (ALG2, #66) -->
            <?php $logoutButtonClass = 'button button--tertiary'; ?>
            <?php include __DIR__ . "/../includes/logout-form.php"; ?>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
