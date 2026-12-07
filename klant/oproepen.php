<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later haalt een klasse de oproepen van de klant uit de database, gegroepeerd per abonnementsperiode.
// Toestanden (Figma):
//   'historiek' K10  oproepen in de huidige en een vorige periode
//   'leeg'      K10b de klant heeft nog geen oproepen
$callsState = 'historiek';

$subscription = [
    'callsIncluded' => 3,
    'endDate' => '13/03/2027',
];

// Nieuwste periode eerst. Enkel bij de huidige periode staat hoeveel oproepen gebruikt zijn.
$periods = [
    [
        'label' => '14/03/2026 tot 13/03/2027',
        'usage' => '2 van 3 gebruikt',
        'calls' => [
            ['title' => '02/12/2026 · Batterij leeg', 'text' => 'E17, 9052 Zwijnaarde · inbegrepen', 'status' => 'Opgelost', 'badge' => 'opgelost'],
            ['title' => '12/04/2026 · Lekke band', 'text' => 'E40, 9070 Destelbergen · inbegrepen', 'status' => 'Opgelost', 'badge' => 'opgelost'],
        ],
    ],
    [
        'label' => '14/03/2025 tot 13/03/2026',
        'usage' => '',
        'calls' => [
            ['title' => '21/01/2026 · Motor slaat af', 'text' => 'Geannuleerd voor aankomst · niet meegeteld', 'status' => 'Geannuleerd', 'badge' => 'geannuleerd'],
            ['title' => '08/10/2025 · Koppeling', 'text' => 'Naar een garage in 9000 Gent · inbegrepen', 'status' => 'Doorverwezen naar garage', 'badge' => 'garage'],
        ],
    ],
];

if ($callsState === 'leeg') {
    $periods = [];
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
                    <p class="empty-state__text">Hier zie je straks je oproepen, per abonnementsperiode. Je hebt er <?php echo htmlspecialchars($subscription['callsIncluded'], ENT_QUOTES, 'UTF-8'); ?> inbegrepen tot <?php echo htmlspecialchars($subscription['endDate'], ENT_QUOTES, 'UTF-8'); ?>.</p>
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
                                <span class="badge badge--<?php echo htmlspecialchars($call['badge'], ENT_QUOTES, 'UTF-8'); ?> list-row__badge"><?php echo htmlspecialchars($call['status'], ENT_QUOTES, 'UTF-8'); ?></span>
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
