<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Format;
use Roadly\Price;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: Terug en een titel, op desktop met de topnavigatie erboven
$headerType = 'main-sub';
$headerTitle = 'Pech melden';
$headerBackPage = 'pech-melden.php';

// Nepdata: later telt een klasse de oproepen in deze periode en berekent ze de kost.
// Welke oproep in de periode (Figma):
//   4  K06  de eerste extra oproep
//   5  K06b de tweede extra oproep (er is al 1 extra oproep gebruikt)
$callNumber = 4;

$callsIncluded = 3;
$extraCallsUsed = $callNumber - $callsIncluded - 1;

// Vaste prijs van een extra oproep uit Price, opgemaakt met Format
$cost = [
    'priceExclVat' => Format::money(Price::getExtraCallPrice()),
    'vat' => Format::money(Price::getVat(Price::getExtraCallPrice())),
    'total' => Format::money(Price::withVat(Price::getExtraCallPrice())),
];

$usedText = 'Je ' . $callsIncluded . ' inbegrepen oproepen zijn gebruikt.';
if ($extraCallsUsed > 0) {
    $usedText = 'Je ' . $callsIncluded . ' inbegrepen oproepen en ' . $extraCallsUsed . ' extra ' . ($extraCallsUsed === 1 ? 'oproep' : 'oproepen') . ' zijn gebruikt. Ook deze oproep is een extra oproep.';
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Extra oproep bevestigen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="confirm-title">
            <h1 id="confirm-title">Dit is je <?php echo htmlspecialchars($callNumber, ENT_QUOTES, 'UTF-8'); ?>e oproep in deze periode</h1>
            <p><?php echo htmlspecialchars($usedText, ENT_QUOTES, 'UTF-8'); ?> De factuur van deze oproep vind je bij Abonnement, onder Facturen.</p>

            <dl class="summary summary--outline">
                <div class="summary__row">
                    <dt class="summary__label">Extra oproep</dt>
                    <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars($cost['priceExclVat'], ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
                <div class="summary__row">
                    <dt class="summary__label">btw <?php echo htmlspecialchars(Price::getVatPercentage(), ENT_QUOTES, 'UTF-8'); ?>%</dt>
                    <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars($cost['vat'], ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
                <div class="summary__row">
                    <dt class="summary__label summary__label--strong">Totaal</dt>
                    <dd class="summary__value"><?php echo htmlspecialchars($cost['total'], ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
            </dl>

            <p class="note note--primary" id="confirm-note">Annuleer je voor een pechverhelper je oproep aanneemt, dan betaal je niets.</p>

            <!-- Verwerkt nog niets: later maakt een klasse de extra oproep aan en gaat de klant naar dashboard.php -->
            <form class="form__fields" action="pech-bevestiging.php" method="post">
                <button class="emergency-button" type="submit" name="action" value="confirm-extra-call" aria-describedby="confirm-note">
                    <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                    Toch pech melden
                </button>
            </form>
            <a class="button button--secondary form__button" href="dashboard.php">Terug naar mijn dashboard</a>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
