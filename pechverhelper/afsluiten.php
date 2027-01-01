<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Call;
use Roadly\Models\Helper;
use Roadly\Models\Assignment;
use Roadly\Price;
use Roadly\Format;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Alleen een aangemelde pechverhelper, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Dossier afsluiten';
$headerBackPage = 'oproep.php';

// De aangemelde pechverhelper (ALG2)
$helperId = $_SESSION['user_id'];

// Wat in het formulier staat. Na een fout blijft staan wat de pechverhelper had ingevuld.
$problem = '';
$garage = '';
$callClosed = false;

// Dossier afsluiten met Doorverwezen naar garage (PRD P3): het probleem is verplicht, de garage optioneel
if (!empty($_POST)) {
    if (isset($_POST['problem'])) {
        $problem = $_POST['problem'];
    }
    if (isset($_POST['garage'])) {
        $garage = $_POST['garage'];
    }

    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $callId = 0;
        if (isset($_POST['call_id'])) {
            $callId = $_POST['call_id'];
        }

        if (Assignment::closeCall($callId, $helperId, 'garage', $problem, $garage)) {
            // Afgesloten: hij is weer beschikbaar en krijgt in de inbox nieuwe voorstellen
            header('Location: inbox.php');
            exit;
        }

        // Tweede klik (of een oud tabblad): de oproep was al afgesloten, er veranderde niets
        $callClosed = true;
    } catch (PDOException $e) {
        $error = 'Het dossier kon niet worden afgesloten. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$helper = Helper::getById($helperId);

// Bestaat deze pechverhelper niet, dan tonen we de foutpagina (404) en stoppen we hier
if (!$helper) {
    include __DIR__ . '/fout.php';
    exit;
}

$call = Helper::getActiveCall($helperId);

// Geen lopende oproep en niets te melden: terug naar de inbox
if (!$call && !$callClosed && !isset($error)) {
    header('Location: inbox.php');
    exit;
}

if ($call) {
    // De hoeveelste oproep dit wordt in de periode van het abonnement (Call telt opgelost en garage)
    $callNumber = Call::getCallNumber($call['subscription_id']);
    $callsIncluded = Call::getFreeCallsPerPeriod();

    // Een extra oproep (extra_fee > 0) krijgt bij het afsluiten een factuur (T-07). Het bedrag komt uit Price.
    $isExtraCall = $call['extra_fee'] > 0;
    $extraCallPrice = Format::money(Price::getExtraCallPrice());
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Dossier afsluiten</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <div class="form form--compact">
            <h1>Doorverwezen naar garage</h1>

            <?php if (isset($error)): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($call): ?>
                <p>De auto kan niet ter plaatse hersteld worden.</p>

                <!-- Assignment::closeCall() controleert alles opnieuw op de server, ook een tweede klik -->
                <form class="form__fields" action="afsluiten.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="call_id" value="<?php echo htmlspecialchars($call['call_id'], ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="input">
                        <label class="input__label" for="problem">Wat is het probleem?</label>
                        <div class="input__box input__box--textarea">
                            <textarea class="input__control input__control--textarea" id="problem" name="problem" rows="4" aria-describedby="problem-help" required><?php echo htmlspecialchars($problem, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                        <p class="input__hint" id="problem-help">Kort en concreet. Dit komt in het dossier.</p>
                    </div>

                    <div class="input">
                        <label class="input__label" for="garage">Naar welke garage? (optioneel)</label>
                        <div class="input__box">
                            <input class="input__control" id="garage" name="garage" type="text" maxlength="150" value="<?php echo htmlspecialchars($garage, ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="garage-help">
                        </div>
                        <p class="input__hint" id="garage-help">De klant ziet dit in zijn historiek.</p>
                    </div>

                    <?php if ($isExtraCall): ?>
                        <p class="note note--small">Dit is een extra oproep: de klant krijgt bij het afsluiten een factuur van <?php echo htmlspecialchars($extraCallPrice, ENT_QUOTES, 'UTF-8'); ?> (excl. btw).</p>
                    <?php else: ?>
                        <p class="note note--small">Deze oproep telt voor de klant als <?php echo htmlspecialchars($callNumber, ENT_QUOTES, 'UTF-8'); ?> van <?php echo htmlspecialchars($callsIncluded, ENT_QUOTES, 'UTF-8'); ?> in de periode.</p>
                    <?php endif; ?>
                    <button class="button button--primary button--large" type="submit">Dossier afsluiten</button>
                </form>

                <a class="button button--secondary button--large" href="oproep.php">Terug naar de oproep</a>
            <?php else: ?>
                <!-- Geen lopende oproep meer: na een tweede klik (V06c) of een fout -->
                <?php if (!isset($error)): ?>
                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Deze oproep is al afgesloten. Er is niets dubbel aangerekend.</p>
                    </div>
                <?php endif; ?>

                <a class="button button--primary button--large" href="inbox.php">Naar mijn inbox</a>
            <?php endif; ?>
        </div>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
