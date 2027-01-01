<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Helper;
use Roadly\Models\Assignment;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Alleen een aangemelde pechverhelper, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// De aangemelde pechverhelper (ALG2)
$helperId = $_SESSION['user_id'];

// Inklokken, pauze of uitklokken. Alleen dit formulier stuurt shift_status mee:
// het formulier van het voorstel post ook naar inbox.php, maar met offer_response.
if (isset($_POST['shift_status'])) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $shiftHelper = new Helper();
        $shiftHelper->setId($helperId);
        $shiftHelper->setShiftStatus($_POST['shift_status']);
        $shiftHelper->updateShiftStatus();

        header('Location: inbox.php');
        exit;
    } catch (PDOException $e) {
        $error = 'Je shift kon niet worden aangepast. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Een voorstel aanvaarden of weigeren met één tik (PRD P3). Assignment controleert of het voorstel
// van deze pechverhelper is, nog loopt, niet geannuleerd is, en of hij deze week nog mag weigeren.
if (isset($_POST['offer_response'])) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $offerId = 0;
        if (isset($_POST['offer_id'])) {
            $offerId = $_POST['offer_id'];
        }

        if ($_POST['offer_response'] === 'aanvaard') {
            Assignment::acceptOffer($offerId, $helperId);
        } elseif ($_POST['offer_response'] === 'geweigerd') {
            Assignment::refuseOffer($offerId, $helperId);
        } else {
            throw new Exception('Kies aanvaarden of weigeren.');
        }

        header('Location: inbox.php');
        exit;
    } catch (PDOException $e) {
        $error = 'Je antwoord kon niet worden opgeslagen. Probeer het later opnieuw.';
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

// De shift komt uit de database: zelfde codes als helpers.shift_status in database/schema.sql
$shiftStatus = $helper['shift_status'];
$hasActiveCall = Helper::hasActiveCall($helperId);

// Pauze en uitklokken kunnen niet tijdens een lopende oproep of een open voorstel (zie Helper::setShiftStatus())
$hasOpenOffer = Assignment::hasOpenOffer($helperId);
$isShiftLocked = $hasActiveCall || $hasOpenOffer;

// Toestand, voorstel en weigeringen komen uit de database (Assignment::getInboxData()):
//   'geen-voorstel'    er is nu geen oproep voor jou
//   'voorstel'         je krijgt een voorstel en hebt 60 s om te aanvaarden of te weigeren
//   'geannuleerd'      de klant annuleerde de oproep tijdens het voorstel
//   'lopende-oproep', 'pauze' en 'offline' volgen uit $hasActiveCall en $shiftStatus
$inboxData = Assignment::getInboxData($helperId);
$inboxState = $inboxData['state'];

$isAvailable = $shiftStatus === 'beschikbaar';
$hasOffer = $inboxState === 'voorstel';

// Max. 3 weigeringen per kalenderweek (PRD Toewijzing). Na 3 verdwijnt de knop Weigeren.
$maxRefusalsPerWeek = $inboxData['maxRefusals'];
$refusalsThisWeek = $inboxData['refusalsThisWeek'];
$canRefuse = $inboxData['canRefuse'];

// Beschikbaar zonder lopende oproep: dan vraagt voorstel.js elke 5 seconden of er een voorstel is
$isWaitingForOffer = $isAvailable && !$hasActiveCall;
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Inbox</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <div class="pechverhelper-inbox<?php if (!$isAvailable) echo ' pechverhelper-inbox--uit'; ?>">
            <section class="pechverhelper-inbox__aside">
                <?php if (isset($error)): ?>
                    <div class="alert alert--error" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <section class="card <?php echo htmlspecialchars($isAvailable ? 'card--brand' : 'card--muted', ENT_QUOTES, 'UTF-8'); ?>" aria-labelledby="shift-title">
                    <div class="card__header">
                        <h2 class="card__title" id="shift-title">Je shift</h2>
                        <span class="badge badge--<?php echo htmlspecialchars($shiftStatus, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(Helper::getShiftLabel($shiftStatus), ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>

                    <?php if ($shiftStatus === 'beschikbaar'): ?>
                        <p class="card__text">Je krijgt voorstellen in de buurt van je locatie. Zolang je ingeklokt bent, deel je je locatie.</p>
                    <?php elseif ($shiftStatus === 'pauze'): ?>
                        <p class="card__text">Je krijgt geen voorstellen tot je de pauze stopt.</p>
                    <?php else: ?>
                        <p class="card__text">Zolang je ingeklokt bent, deel je je locatie en krijg je voorstellen.</p>
                    <?php endif; ?>

                    <!-- Helper::setShiftStatus() controleert op de server ook dat pauze en uitklokken niet kunnen tijdens een oproep of een voorstel -->
                    <form class="pechverhelper-inbox__shift-actions" action="inbox.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php if ($shiftStatus === 'offline'): ?>
                            <button class="button button--primary button--large" type="submit" name="shift_status" value="beschikbaar">Inklokken</button>
                        <?php elseif ($shiftStatus === 'pauze'): ?>
                            <button class="button button--primary button--large" type="submit" name="shift_status" value="beschikbaar">Pauze stoppen</button>
                            <button class="button button--secondary button--large" type="submit" name="shift_status" value="offline">Uitklokken</button>
                        <?php else: ?>
                            <!-- voorstel.js schakelt deze knoppen uit zodra er een voorstel binnenkomt -->
                            <button class="button button--secondary button--large" id="pause-button" type="submit" name="shift_status" value="pauze" aria-describedby="shift-locked-info"<?php if ($isShiftLocked) echo ' disabled'; ?>>Pauze</button>
                            <button class="button button--secondary button--large" id="clock-out-button" type="submit" name="shift_status" value="offline" aria-describedby="shift-locked-info"<?php if ($isShiftLocked) echo ' disabled'; ?>>Uitklokken</button>
                        <?php endif; ?>
                    </form>

                    <?php if ($hasActiveCall): ?>
                        <p class="card__text" id="shift-locked-info">Pauze en uitklokken kan pas als je oproep afgesloten is.</p>
                    <?php elseif ($isAvailable): ?>
                        <p class="card__text" id="shift-locked-info"<?php if (!$hasOpenOffer) echo ' hidden'; ?>>Pauze en uitklokken kan pas als je het voorstel beantwoord hebt.</p>
                    <?php endif; ?>
                </section>
            </section>

            <section class="pechverhelper-inbox__content">
                <?php if ($shiftStatus === 'offline'): ?>
                    <h1 class="visually-hidden">Inbox</h1>

                    <div class="empty-state">
                        <h2 class="empty-state__title">Je bent uitgeklokt</h2>
                        <p class="empty-state__text">Klok in om voorstellen te krijgen.</p>
                    </div>
                <?php elseif ($shiftStatus === 'pauze'): ?>
                    <h1 class="visually-hidden">Inbox</h1>

                    <div class="empty-state">
                        <h2 class="empty-state__title">Je bent in pauze</h2>
                        <p class="empty-state__text">Je krijgt geen voorstellen. Stop de pauze als je weer klaar bent.</p>
                    </div>
                <?php elseif ($hasActiveCall): ?>
                    <h1>Inbox</h1>

                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Je hebt een lopende oproep. Je krijgt pas een nieuw voorstel als je die hebt afgesloten.</p>
                    </div>

                    <a class="button button--primary button--large" href="oproep.php">Naar mijn oproep</a>
                <?php else: ?>
                    <!-- Beschikbaar zonder lopende oproep. Beide blokken staan op de pagina:
                         voorstel.js wisselt ertussen met hidden, zonder de pagina te herladen. -->
                    <div class="pechverhelper-inbox__content" id="offer-block"<?php if (!$hasOffer) echo ' hidden'; ?>>
                        <h1>Nieuw voorstel</h1>

                        <div class="alert alert--info" id="max-refusals-info" role="status"<?php if ($canRefuse) echo ' hidden'; ?>>
                            <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                            <p class="alert__text">Je hebt deze week al <?php echo htmlspecialchars($maxRefusalsPerWeek, ENT_QUOTES, 'UTF-8'); ?> keer geweigerd. Tot maandag kun je een voorstel alleen nog aanvaarden.</p>
                        </div>

                        <article class="card" aria-labelledby="offer-title">
                            <div class="card__header">
                                <span class="badge badge--toegewezen">Toegewezen</span>
                                <!-- Resterende seconden, berekend door de server uit offered_at. voorstel.js telt elke seconde af. -->
                                <p class="card__meta">Nog <span id="offer-seconds"><?php echo htmlspecialchars($inboxData['secondsLeft'], ENT_QUOTES, 'UTF-8'); ?></span> s</p>
                            </div>
                            <h2 class="card__title card__title--large" id="offer-title"><?php echo htmlspecialchars($inboxData['title'], ENT_QUOTES, 'UTF-8'); ?></h2>

                            <dl class="summary summary--plain">
                                <div class="summary__row">
                                    <dt class="summary__label">Afstand</dt>
                                    <dd class="summary__value" id="offer-distance"><?php echo htmlspecialchars($inboxData['distance'], ENT_QUOTES, 'UTF-8'); ?></dd>
                                </div>
                                <div class="summary__row">
                                    <dt class="summary__label">Voertuig</dt>
                                    <dd class="summary__value" id="offer-vehicle-type"><?php echo htmlspecialchars($inboxData['vehicleType'], ENT_QUOTES, 'UTF-8'); ?></dd>
                                </div>
                                <div class="summary__row">
                                    <dt class="summary__label">Gemeente</dt>
                                    <dd class="summary__value" id="offer-place"><?php echo htmlspecialchars($inboxData['place'], ENT_QUOTES, 'UTF-8'); ?></dd>
                                </div>
                            </dl>

                            <!-- Assignment::acceptOffer() en refuseOffer() controleren alles opnieuw op de server -->
                            <form class="pechverhelper-inbox__offer-actions" id="offer-actions" action="inbox.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="offer_id" id="offer-id" value="<?php echo htmlspecialchars($inboxData['offerId'], ENT_QUOTES, 'UTF-8'); ?>">
                                <button class="button button--primary button--large" type="submit" name="offer_response" value="aanvaard">Aanvaarden</button>
                                <button class="button button--secondary button--large" id="refuse-button" type="submit" name="offer_response" value="geweigerd"<?php if (!$canRefuse) echo ' hidden'; ?>>Weigeren</button>
                            </form>

                            <p class="card__text" id="offer-expired" hidden>Dit voorstel is verlopen. Je krijgt een nieuw voorstel zodra iemand hulp nodig heeft.</p>

                            <p class="card__text">Weigeringen deze week: <span id="refusals-this-week"><?php echo htmlspecialchars($refusalsThisWeek, ENT_QUOTES, 'UTF-8'); ?></span> van <?php echo htmlspecialchars($maxRefusalsPerWeek, ENT_QUOTES, 'UTF-8'); ?></p>
                        </article>
                    </div>

                    <div class="pechverhelper-inbox__content" id="waiting-block"<?php if ($hasOffer) echo ' hidden'; ?>>
                        <h1>Inbox</h1>

                        <div class="alert alert--warning" id="cancelled-info" role="alert"<?php if ($inboxState !== 'geannuleerd') echo ' hidden'; ?>>
                            <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                            <p class="alert__text">De klant heeft de oproep geannuleerd. Je krijgt een nieuw voorstel zodra iemand hulp nodig heeft.</p>
                        </div>

                        <div class="empty-state">
                            <img class="empty-state__icon" src="../assets/icons/info-circle.svg" alt="" width="24" height="24">
                            <h2 class="empty-state__title">Wachten op een oproep</h2>
                            <p class="empty-state__text">Je krijgt een voorstel zodra iemand in de buurt hulp nodig heeft.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

    <?php if ($shiftStatus !== 'offline'): ?>
        <!-- Ingeklokt (ook in pauze): locatie.js stuurt de locatie met dit token naar locatie-opslaan.php -->
        <input type="hidden" id="csrf-token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <script src="../js/pechverhelper/locatie.js"></script>
    <?php endif; ?>

    <?php if ($isWaitingForOffer): ?>
        <!-- Beschikbaar zonder lopende oproep: voorstel.js vraagt elke 5 seconden met hetzelfde token of er een voorstel is -->
        <script src="../js/pechverhelper/voorstel.js"></script>
    <?php endif; ?>
</body>
</html>
