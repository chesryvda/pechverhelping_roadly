<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later vervangen door gegevens uit een klasse. De HTML hieronder blijft dan gelijk.
$helpers = [
    ['name' => 'Kevin Claes', 'employeeNumber' => 'V-0142', 'region' => '9000', 'account' => 'Actief', 'accountBadge' => 'actief', 'availability' => 'Beschikbaar', 'availabilityBadge' => 'beschikbaar', 'handledCalls' => 87, 'isActive' => true],
    ['name' => 'Ruben Peeters', 'employeeNumber' => 'V-0157', 'region' => '9800', 'account' => 'Actief', 'accountBadge' => 'actief', 'availability' => 'Niet beschikbaar', 'availabilityBadge' => 'niet-beschikbaar', 'handledCalls' => 64, 'isActive' => true],
    ['name' => 'Nora Vermeulen', 'employeeNumber' => 'V-0163', 'region' => '9100', 'account' => 'Gedeactiveerd', 'accountBadge' => 'gedeactiveerd', 'availability' => 'Niet beschikbaar', 'availabilityBadge' => 'niet-beschikbaar', 'handledCalls' => 12, 'isActive' => false],
];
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

        <p class="note note--small">Een nieuwe pechverhelper krijgt een bedrijfs-e-mail en een tijdelijk wachtwoord. Bij de eerste aanmelding kiest hij een eigen wachtwoord. Zet een account op Gedeactiveerd om aanmelden te blokkeren.</p>

        <div class="admin-table">
            <table class="admin-table__table">
                <thead class="admin-table__head">
                    <tr>
                        <th class="admin-table__heading" scope="col">Naam</th>
                        <th class="admin-table__heading" scope="col">Personeelsnr.</th>
                        <th class="admin-table__heading" scope="col">Werkregio</th>
                        <th class="admin-table__heading admin-table__heading--status" scope="col">Account</th>
                        <th class="admin-table__heading admin-table__heading--status admin-table__heading--hide-tablet" scope="col">Beschikbaarheid</th>
                        <th class="admin-table__heading admin-table__heading--hide-tablet" scope="col">Afgehandeld</th>
                        <th class="admin-table__heading admin-table__heading--action" scope="col">Actie</th>
                    </tr>
                </thead>
                <tbody class="admin-table__body">
                    <?php foreach ($helpers as $helper): ?>
                        <!-- De naam is de link; met CSS wordt de hele rij klikbaar. Later: pechverhelper-detail.php?id=... -->
                        <tr class="admin-table__row admin-table__row--link">
                            <th class="admin-table__cell admin-table__cell--title" scope="row"><a href="pechverhelper-detail.php" class="admin-table__link"><?php echo htmlspecialchars($helper['name'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($helper['employeeNumber'], ENT_QUOTES, 'UTF-8'); ?></a></th>
                            <td class="admin-table__cell admin-table__cell--hide-mobile" data-label="Naam"><a href="pechverhelper-detail.php" class="admin-table__link"><?php echo htmlspecialchars($helper['name'], ENT_QUOTES, 'UTF-8'); ?></a></td>
                            <td class="admin-table__cell admin-table__cell--hide-mobile" data-label="Personeelsnr."><?php echo htmlspecialchars($helper['employeeNumber'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell" data-label="Werkregio"><?php echo htmlspecialchars($helper['region'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell" data-label="Account"><span class="badge badge--<?php echo htmlspecialchars($helper['accountBadge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($helper['account'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Beschikbaarheid"><span class="badge badge--<?php echo htmlspecialchars($helper['availabilityBadge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($helper['availability'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Afgehandeld"><?php echo htmlspecialchars($helper['handledCalls'], ENT_QUOTES, 'UTF-8'); ?></td>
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
