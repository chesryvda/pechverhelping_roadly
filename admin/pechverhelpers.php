<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../classes/Models/Helper.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later vervangen door gegevens uit een klasse. De HTML hieronder blijft dan gelijk.
// availabilityBadge: offline, beschikbaar of pauze (helpers.shift_status), of op-oproep (berekend: actieve oproep).
// vehicleTypes: codes uit de tabel vehicle_types. refusalsThisWeek: weigeringen van maandag tot zondag.
$helpers = [
    ['name' => 'Kevin Claes', 'employeeNumber' => 'V-0142', 'region' => '9000', 'account' => 'Actief', 'accountBadge' => 'actief', 'availability' => 'Op oproep', 'availabilityBadge' => 'op-oproep', 'vehicleTypes' => ['personenwagen', 'bestelwagen'], 'handledCalls' => 87, 'refusalsThisWeek' => 1, 'isActive' => true],
    ['name' => 'Ruben Peeters', 'employeeNumber' => 'V-0157', 'region' => '9800', 'account' => 'Actief', 'accountBadge' => 'actief', 'availability' => 'Beschikbaar', 'availabilityBadge' => 'beschikbaar', 'vehicleTypes' => ['motorfiets', 'personenwagen'], 'handledCalls' => 64, 'refusalsThisWeek' => 3, 'isActive' => true],
    ['name' => 'Bram Hermans', 'employeeNumber' => 'V-0171', 'region' => '9800', 'account' => 'Actief', 'accountBadge' => 'actief', 'availability' => 'Op oproep', 'availabilityBadge' => 'op-oproep', 'vehicleTypes' => ['personenwagen', 'camper'], 'handledCalls' => 41, 'refusalsThisWeek' => 0, 'isActive' => true],
    ['name' => 'Ines Desmet', 'employeeNumber' => 'V-0184', 'region' => '9000', 'account' => 'Actief', 'accountBadge' => 'actief', 'availability' => 'Beschikbaar', 'availabilityBadge' => 'beschikbaar', 'vehicleTypes' => ['personenwagen', 'bestelwagen', 'camper'], 'handledCalls' => 23, 'refusalsThisWeek' => 0, 'isActive' => true],
    ['name' => 'Wout Verstraete', 'employeeNumber' => 'V-0190', 'region' => '9050', 'account' => 'Actief', 'accountBadge' => 'actief', 'availability' => 'Beschikbaar', 'availabilityBadge' => 'beschikbaar', 'vehicleTypes' => ['motorfiets', 'personenwagen'], 'handledCalls' => 9, 'refusalsThisWeek' => 1, 'isActive' => true],
    ['name' => 'Sarah Lambrecht', 'employeeNumber' => 'V-0176', 'region' => '9200', 'account' => 'Actief', 'accountBadge' => 'actief', 'availability' => 'Pauze', 'availabilityBadge' => 'pauze', 'vehicleTypes' => ['personenwagen'], 'handledCalls' => 35, 'refusalsThisWeek' => 2, 'isActive' => true],
    ['name' => 'Nora Vermeulen', 'employeeNumber' => 'V-0163', 'region' => '9100', 'account' => 'Gedeactiveerd', 'accountBadge' => 'gedeactiveerd', 'availability' => 'Offline', 'availabilityBadge' => 'offline', 'vehicleTypes' => ['personenwagen'], 'handledCalls' => 12, 'refusalsThisWeek' => 0, 'isActive' => false],
];

// Nepdata: later komen de labels uit een klasse en het maximum uit de config
$vehicleTypeLabels = Helper::getVehicleTypeLabels();
$maxRefusalsPerWeek = Helper::getMaxRefusalsPerWeek();
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin pechverhelpers</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper admin-page">
        <h1>Pechverhelpers</h1>

        <a href="pechverhelper-toevoegen.php" class="button button--primary admin-page__action admin-page__action--full-mobile">Pechverhelper toevoegen</a>

        <p class="note note--small">Een nieuwe pechverhelper krijgt een bedrijfs-e-mail en een tijdelijk wachtwoord. Bij de eerste aanmelding kiest hij een eigen wachtwoord. Zet een account op Gedeactiveerd om aanmelden te blokkeren. Weigeringen tellen per week, van maandag tot zondag. Na 3 weigeringen kan een pechverhelper die week niet meer weigeren.</p>

        <div class="admin-table">
            <table class="admin-table__table">
                <thead class="admin-table__head">
                    <tr>
                        <th class="admin-table__heading" scope="col">Naam</th>
                        <th class="admin-table__heading admin-table__heading--wide-only" scope="col">Personeelsnr.</th>
                        <th class="admin-table__heading admin-table__heading--narrow" scope="col">Werkregio</th>
                        <th class="admin-table__heading" scope="col">Status</th>
                        <th class="admin-table__heading admin-table__heading--hide-tablet" scope="col">Voertuigtypes</th>
                        <th class="admin-table__heading admin-table__heading--narrow admin-table__heading--hide-tablet" scope="col">Afgehandeld</th>
                        <th class="admin-table__heading admin-table__heading--narrow admin-table__heading--hide-tablet" scope="col">Weigeringen</th>
                        <th class="admin-table__heading admin-table__heading--action" scope="col">Actie</th>
                    </tr>
                </thead>
                <tbody class="admin-table__body">
                    <?php foreach ($helpers as $helper): ?>
                        <?php
                        // Een gedeactiveerd account toont "Gedeactiveerd" in plaats van de status
                        $statusLabel = $helper['isActive'] ? $helper['availability'] : $helper['account'];
                        $statusBadge = $helper['isActive'] ? $helper['availabilityBadge'] : $helper['accountBadge'];

                        $vehicleTypeNames = [];
                        foreach ($helper['vehicleTypes'] as $vehicleType) {
                            $vehicleTypeNames[] = $vehicleTypeLabels[$vehicleType];
                        }
                        ?>
                        <!-- De naam is de link; met CSS wordt de hele rij klikbaar. Later: pechverhelper-detail.php?id=... -->
                        <tr class="admin-table__row admin-table__row--link">
                            <th class="admin-table__cell admin-table__cell--title" scope="row"><a href="pechverhelper-detail.php" class="admin-table__link"><?php echo htmlspecialchars($helper['name'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($helper['employeeNumber'], ENT_QUOTES, 'UTF-8'); ?></a></th>
                            <td class="admin-table__cell admin-table__cell--hide-mobile" data-label="Naam"><a href="pechverhelper-detail.php" class="admin-table__link"><?php echo htmlspecialchars($helper['name'], ENT_QUOTES, 'UTF-8'); ?></a></td>
                            <td class="admin-table__cell admin-table__cell--wide-only" data-label="Personeelsnr."><?php echo htmlspecialchars($helper['employeeNumber'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell" data-label="Werkregio"><?php echo htmlspecialchars($helper['region'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell" data-label="Status"><span class="badge badge--<?php echo htmlspecialchars($statusBadge, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Voertuigtypes"><?php echo htmlspecialchars(implode(', ', $vehicleTypeNames), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Afgehandeld"><?php echo htmlspecialchars($helper['handledCalls'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Weigeringen deze week"><?php echo htmlspecialchars($helper['refusalsThisWeek'] . ' van ' . $maxRefusalsPerWeek, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell admin-table__cell--action">
                                <!-- Werkt nog niet: de dialoog (A07) en het formulier komen later -->
                                <?php if ($helper['isActive']): ?>
                                    <button type="button" class="button button--danger">Deactiveren</button>
                                <?php else: ?>
                                    <button type="button" class="button button--secondary">Activeren</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
