<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later bepaalt een klasse de toestand en de oproepen uit de database. De HTML hieronder blijft dan gelijk.
// Toestanden van de inbox (Figma):
//   'beschikbaar'      V04  open oproepen in je regio
//   'lopende-oproep'   V04b je hebt al een oproep, accepteren kan niet
//   'niet-beschikbaar' V05  beschikbaarheid staat uit, inbox verborgen
//   'al-aangenomen'    V09  een collega was je net voor
//   'geannuleerd'      V09b de klant heeft de oproep geannuleerd
//   'geen-oproepen'    V10  er wacht niemand in je regio
$inboxState = 'beschikbaar';

$region = '9000';

$calls = [
    ['id' => 101, 'title' => 'Batterij leeg', 'location' => 'E17 richting Antwerpen, km 52,3 · 9052 Zwijnaarde', 'description' => 'Start niet meer na tankbeurt.', 'minutes' => 12],
    ['id' => 102, 'title' => 'Lekke band', 'location' => 'R4 richting Merelbeke · 9050 Gentbrugge', 'description' => 'Band rechts achter plat. Reservewiel aanwezig.', 'minutes' => 4],
    ['id' => 103, 'title' => 'Sleutels in de auto', 'location' => 'Kerkstraat 40 · 9000 Gent', 'description' => 'Auto op slot, sleutels liggen op de zetel.', 'minutes' => 1],
];

$isAvailable = $inboxState !== 'niet-beschikbaar';
$hasActiveCall = $inboxState === 'lopende-oproep';

// V09 en V09b: de eerste oproep is net weg uit de lijst, de pechverhelper krijgt een waarschuwing
$warning = '';

if ($inboxState === 'al-aangenomen') {
    $goneCall = array_shift($calls);
    $warning = 'Een collega heeft "' . $goneCall['title'] . '" net aangenomen. Kies een andere oproep.';
}

if ($inboxState === 'geannuleerd') {
    $goneCall = array_shift($calls);
    $warning = 'De klant heeft "' . $goneCall['title'] . '" geannuleerd. Kies een andere oproep.';
}

if ($inboxState === 'geen-oproepen') {
    $calls = [];
}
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
                <?php if ($warning !== ''): ?>
                    <div class="alert alert--warning" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($warning, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Beschikbaarheid aan- of uitzetten werkt pas later (formulier of JS). Met een lopende oproep kan het niet. -->
                <div class="card <?php echo $isAvailable ? 'card--brand' : 'card--muted'; ?>">
                    <div class="card__header card__header--control">
                        <div class="card__content">
                            <?php if ($isAvailable): ?>
                                <label class="card__title" for="availability">Beschikbaar</label>
                                <p class="card__text" id="availability-help">Je krijgt oproepen uit regio <?php echo htmlspecialchars($region, ENT_QUOTES, 'UTF-8'); ?> en omgeving.</p>
                            <?php else: ?>
                                <label class="card__title" for="availability">Niet beschikbaar</label>
                                <p class="card__text" id="availability-help">Je krijgt geen oproepen.</p>
                            <?php endif; ?>
                        </div>
                        <input class="switch" id="availability" name="availability" type="checkbox" role="switch" aria-describedby="availability-help"<?php if ($isAvailable) echo ' checked'; ?><?php if ($hasActiveCall) echo ' disabled'; ?>>
                    </div>
                </div>
            </section>

            <section class="pechverhelper-inbox__content">
                <?php if (!$isAvailable): ?>
                    <h1 class="visually-hidden">Inbox</h1>

                    <div class="empty-state">
                        <h2 class="empty-state__title">Je inbox is verborgen</h2>
                        <p class="empty-state__text">Zet je beschikbaarheid aan om de open oproepen in je regio te zien.</p>
                        <button class="button button--primary button--large" type="button">Beschikbaar worden</button>
                    </div>
                <?php else: ?>
                    <h1>Open oproepen</h1>

                    <?php if ($hasActiveCall): ?>
                        <div class="alert alert--info" role="status" id="active-call-info">
                            <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                            <p class="alert__text">Je hebt al een lopende oproep. Sluit die eerst af voor je een nieuwe aanneemt of je beschikbaarheid uitzet.</p>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($calls)): ?>
                        <div class="empty-state">
                            <img class="empty-state__icon" src="../assets/icons/info-circle.svg" alt="" width="24" height="24">
                            <h2 class="empty-state__title">Geen open oproepen</h2>
                            <p class="empty-state__text">Er wacht nu niemand in regio <?php echo htmlspecialchars($region, ENT_QUOTES, 'UTF-8'); ?> en omgeving. De lijst ververst vanzelf elke 15 seconden.</p>
                        </div>
                    <?php else: ?>
                        <p class="note note--small"><?php echo htmlspecialchars(count($calls), ENT_QUOTES, 'UTF-8'); ?> in je regio. De lijst ververst vanzelf. Voertuiggegevens zie je na het accepteren.</p>

                        <ul class="pechverhelper-inbox__list">
                            <?php foreach ($calls as $call): ?>
                                <li>
                                    <article class="card">
                                        <div class="card__header">
                                            <span class="badge badge--wachten">Wachten op hulp</span>
                                            <time class="card__meta" datetime="PT<?php echo htmlspecialchars($call['minutes'], ENT_QUOTES, 'UTF-8'); ?>M"><?php echo htmlspecialchars($call['minutes'], ENT_QUOTES, 'UTF-8'); ?> min</time>
                                        </div>
                                        <h2 class="card__title card__title--large"><?php echo htmlspecialchars($call['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                                        <p class="card__body"><?php echo htmlspecialchars($call['location'], ENT_QUOTES, 'UTF-8'); ?></p>
                                        <p class="card__text"><?php echo htmlspecialchars($call['description'], ENT_QUOTES, 'UTF-8'); ?></p>

                                        <!-- Verwerkt nog niets: later zet de klasse een lock op de oproep (V09 als een collega sneller was) -->
                                        <form action="inbox.php" method="post">
                                            <input type="hidden" name="call_id" value="<?php echo htmlspecialchars($call['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php if ($hasActiveCall): ?>
                                                <button class="button button--primary button--large" type="submit" disabled aria-describedby="active-call-info">Accepteren</button>
                                            <?php else: ?>
                                                <button class="button button--primary button--large" type="submit">Accepteren</button>
                                            <?php endif; ?>
                                        </form>
                                    </article>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
