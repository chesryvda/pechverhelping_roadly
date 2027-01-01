<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Format;
use Roadly\Models\Call;
use Roadly\Models\Vehicle;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Alleen een aangemelde klant, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// De aangemelde klant (ALG2)
$customerId = $_SESSION['user_id'];

// Toestanden (Figma):
//   K10  oproepen, gegroepeerd per abonnementsperiode (nieuwste eerst)
//   K10b de klant heeft nog geen oproepen ($periods is leeg)
try {
    $vehicles = Vehicle::getByCustomerId($customerId);
    if (count($vehicles) === 0) {
        header('Location: fout.php');
        exit;
    }
    $calls = Call::getByCustomerId($customerId);

    // Voor de lege toestand: het abonnement van het eerste voertuig
    $firstSubscription = Vehicle::getCurrentSubscription($vehicles[0]['vehicle_id']);
    $callsIncluded = Call::getFreeCallsPerPeriod();
    $hasTwoVehicles = count($vehicles) == 2;
    $today = date('Y-m-d');

    // De oproepen komen nieuwste eerst binnen. Een periode = één abonnement (subscription_id),
    // dus de periode met de nieuwste oproep komt bovenaan.
    $periods = [];
    foreach ($calls as $call) {
        $subscriptionId = $call['subscription_id'];

        if (!isset($periods[$subscriptionId])) {
            $label = Format::date($call['start_date']) . ' tot ' . Format::date($call['end_date']);
            // Bij 2 voertuigen loopt elk abonnement in een andere periode: zet de nummerplaat erbij
            if ($hasTwoVehicles) {
                $label = $call['license_plate'] . ' · ' . $label;
            }

            // Enkel bij de huidige periode staat hoeveel oproepen gebruikt zijn
            $usage = '';
            if ($call['start_date'] <= $today && $call['end_date'] >= $today) {
                $usage = Call::countUsedBySubscriptionId($subscriptionId) . ' van ' . $callsIncluded . ' gebruikt';
            }

            $periods[$subscriptionId] = ['label' => $label, 'usage' => $usage, 'calls' => []];
        }

        // Tweede regel: waar het was en of de oproep meetelt
        $countText = ' · inbegrepen';
        if ($call['extra_fee'] > 0) {
            $countText = ' · extra oproep';
        }
        $text = Call::getLocationText($call) . $countText;
        if ($call['status'] === 'garage') {
            $garageName = 'een garage';
            if (!empty($call['garage'])) {
                $garageName = $call['garage'];
            }
            $text = 'Naar ' . $garageName . $countText;
        }
        if ($call['status'] === 'geannuleerd') {
            $text = 'Geannuleerd · niet meegeteld';
        }
        if (in_array($call['status'], ['wachten', 'toegewezen', 'onderweg', 'bezig'])) {
            $text = Call::getLocationText($call) . ' · loopt nog';
        }

        $periods[$subscriptionId]['calls'][] = [
            'title' => Format::date($call['created_at']) . ' · ' . Call::getBreakdownTypeLabel($call['breakdown_type']),
            'text' => $text,
            'status' => $call['status'],
        ];
    }
} catch (PDOException $e) {
    // Databasefout: toon de technische melding niet aan de klant
    error_log('oproepen.php: ' . $e->getMessage());
    header('Location: fout.php?fout=500');
    exit;
}

$emptyText = 'Hier zie je straks je oproepen, per abonnementsperiode.';
if ($firstSubscription) {
    $emptyText = $emptyText . ' Je hebt er ' . $callsIncluded . ' inbegrepen tot ' . Format::date($firstSubscription['end_date']) . '.';
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Je oproepen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <div class="klant-oproepen">
            <h1>Je oproepen</h1>

            <?php if (count($periods) === 0): ?>
                <div class="empty-state">
                    <img class="empty-state__icon" src="../assets/icons/info-circle.svg" alt="" width="24" height="24">
                    <h2 class="empty-state__title">Nog geen oproepen</h2>
                    <p class="empty-state__text"><?php echo htmlspecialchars($emptyText, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php else: ?>
                <?php foreach ($periods as $period): ?>
                    <h2 class="klant-oproepen__period">
                        <?php echo htmlspecialchars($period['label'], ENT_QUOTES, 'UTF-8'); ?><?php if ($period['usage'] !== '') echo ' · ' . htmlspecialchars($period['usage'], ENT_QUOTES, 'UTF-8'); ?>
                    </h2>

                    <ul class="klant-oproepen__list">
                        <?php foreach ($period['calls'] as $call): ?>
                            <li class="list-row">
                                <div class="list-row__content">
                                    <p class="list-row__title"><?php echo htmlspecialchars($call['title'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="list-row__text"><?php echo htmlspecialchars($call['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                <span class="badge badge--<?php echo htmlspecialchars($call['status'], ENT_QUOTES, 'UTF-8'); ?> list-row__badge"><?php echo htmlspecialchars(Call::getStatusLabel($call['status']), ENT_QUOTES, 'UTF-8'); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
