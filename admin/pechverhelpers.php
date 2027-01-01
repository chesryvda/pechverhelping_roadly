<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Helper;
use Roadly\Models\Assignment;
use Roadly\Format;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Alleen een aangemelde admin, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Deactiveren (A-15, na de dialoog A07) en weer activeren (X-18): een POST met de id van de pechverhelper
$error = '';
if (!empty($_POST)) {
    try {
        include __DIR__ . '/../includes/check-csrf.php';
        if (!isset($_POST['helper_id']) || !Helper::getById($_POST['helper_id'])) {
            throw new Exception('Deze pechverhelper bestaat niet.');
        }

        $helperToChange = new Helper();
        $helperToChange->setId($_POST['helper_id']);
        // setIsActive() weigert deactiveren tijdens een lopende oproep (A07b), ook als iemand het formulier nabootst
        $helperToChange->setIsActive($_POST['action'] === 'activate');
        $helperToChange->updateIsActive();

        header('Location: pechverhelpers.php');
        exit;
    } catch (PDOException $e) {
        $error = 'De pechverhelper kon niet worden aangepast. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// De dialoog A07/A07b: de knop Deactiveren is een link naar pechverhelpers.php?deactiveren=<id>
$deactivateHelper = null;
if (isset($_GET['deactiveren']) && ctype_digit($_GET['deactiveren'])) {
    $row = Helper::getById($_GET['deactiveren']);
    if ($row && $row['is_active'] == 1) {
        $deactivateHelper = [
            'helperId' => $row['helper_id'],
            'name' => $row['first_name'] . ' ' . $row['last_name'],
            'firstName' => $row['first_name'],
        ];
        $hasActiveCall = Helper::hasActiveCall($row['helper_id']);
        $deactivateCallPlate = '';
        $activeCall = Helper::getActiveCall($row['helper_id']);
        if ($activeCall) {
            $deactivateCallPlate = $activeCall['license_plate'];
        }
    }
}

// De lijst van de pechverhelpers uit de database (AD1, A-03), met hun status.
// statusBadge: beschikbaar, pauze of offline (helpers.shift_status), op-oproep (berekend: lopende oproep) of gedeactiveerd.
// refusalsThisWeek: weigeringen van maandag tot zondag (Assignment, van Aarn).
$helpers = [];
foreach (Helper::getAllForAdmin() as $row) {
    // Beschikbaar, pauze, op oproep of offline, of Gedeactiveerd (js/admin/nu-actief.js vernieuwt die live, #96)
    $status = Helper::getAdminStatus($row);

    $employeeNumber = $row['employee_number'];
    if ($employeeNumber === null) {
        $employeeNumber = '–';
    }

    $helpers[] = [
        'helperId' => $row['helper_id'],
        'name' => $row['first_name'] . ' ' . $row['last_name'],
        'employeeNumber' => $employeeNumber,
        'status' => $status['label'],
        'statusBadge' => $status['badge'],
        'vehicleTypes' => Helper::getVehicleTypes($row['helper_id']),
        'handledCalls' => $row['handled_calls'],
        'refusalsThisWeek' => Assignment::countRefusalsThisWeek($row['helper_id']),
        'isActive' => $row['is_active'] == 1,
    ];
}

$vehicleTypeLabels = Helper::getVehicleTypeLabels();

// Live vernieuwen: het uur van deze gegevens, voor de melding als vernieuwen niet lukt
$lastUpdate = Format::time(date('Y-m-d H:i:s'));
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

        <p class="note note--small">Een nieuwe pechverhelper krijgt een bedrijfs-e-mail en een tijdelijk wachtwoord. Bij de eerste aanmelding kiest hij een eigen wachtwoord. Zet een account op Gedeactiveerd om aanmelden te blokkeren. Weigeringen tellen per week, van maandag tot zondag. Na <?php echo htmlspecialchars($maxRefusalsPerWeek, ENT_QUOTES, 'UTF-8'); ?> weigeringen kan een pechverhelper die week niet meer weigeren.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert--error" role="alert">
                <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        <?php endif; ?>

        <!-- js/admin/nu-actief.js toont dit als de status niet vernieuwd kan worden -->
        <div class="alert alert--warning" id="refresh-error" role="alert" hidden>
            <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
            <p class="alert__text">We kunnen de status nu niet vernieuwen. Laatste update om <span id="last-update"><?php echo htmlspecialchars($lastUpdate, ENT_QUOTES, 'UTF-8'); ?></span>.</p>
        </div>

        <div class="admin-table">
            <table class="admin-table__table">
                <thead class="admin-table__head">
                    <tr>
                        <th class="admin-table__heading" scope="col">Naam</th>
                        <th class="admin-table__heading admin-table__heading--wide-only" scope="col">Personeelsnr.</th>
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
                        $vehicleTypeNames = [];
                        foreach ($helper['vehicleTypes'] as $vehicleType) {
                            $vehicleTypeNames[] = $vehicleTypeLabels[$vehicleType];
                        }
                        ?>
                        <!-- De naam is de link; met CSS wordt de hele rij klikbaar -->
                        <?php $detailUrl = 'pechverhelper-detail.php?id=' . $helper['helperId']; ?>
                        <tr class="admin-table__row admin-table__row--link" data-helper-id="<?php echo htmlspecialchars($helper['helperId'], ENT_QUOTES, 'UTF-8'); ?>">
                            <th class="admin-table__cell admin-table__cell--title" scope="row"><a href="<?php echo htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8'); ?>" class="admin-table__link"><?php echo htmlspecialchars($helper['name'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($helper['employeeNumber'], ENT_QUOTES, 'UTF-8'); ?></a></th>
                            <td class="admin-table__cell admin-table__cell--hide-mobile" data-label="Naam"><a href="<?php echo htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8'); ?>" class="admin-table__link"><?php echo htmlspecialchars($helper['name'], ENT_QUOTES, 'UTF-8'); ?></a></td>
                            <td class="admin-table__cell admin-table__cell--wide-only" data-label="Personeelsnr."><?php echo htmlspecialchars($helper['employeeNumber'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell" data-label="Status"><span class="badge badge--<?php echo htmlspecialchars($helper['statusBadge'], ENT_QUOTES, 'UTF-8'); ?> js-helper-status"><?php echo htmlspecialchars($helper['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Voertuigtypes"><?php echo htmlspecialchars(implode(', ', $vehicleTypeNames), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Afgehandeld"><?php echo htmlspecialchars($helper['handledCalls'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Weigeringen deze week"><?php echo htmlspecialchars($helper['refusalsThisWeek'] . ' van ' . $maxRefusalsPerWeek, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell admin-table__cell--action">
                                <?php if ($helper['isActive']): ?>
                                    <!-- Opent de dialoog A07 (of A07b bij een lopende oproep) -->
                                    <a class="button button--danger" href="pechverhelpers.php?deactiveren=<?php echo htmlspecialchars($helper['helperId'], ENT_QUOTES, 'UTF-8'); ?>">Deactiveren</a>
                                <?php else: ?>
                                    <!-- Weer activeren (X-18) heeft geen bevestiging nodig: er gaat niets verloren -->
                                    <form action="pechverhelpers.php" method="post">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="helper_id" value="<?php echo htmlspecialchars($helper['helperId'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <button class="button button--secondary" type="submit" name="action" value="activate">Activeren</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($helpers)): ?>
                        <tr class="admin-table__row">
                            <td class="admin-table__cell" colspan="7">Nog geen pechverhelpers. Voeg er een toe met de knop hierboven.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <?php if ($deactivateHelper !== null): ?>
        <?php include __DIR__ . "/../includes/admin-deactivate-dialog.php"; ?>
    <?php endif; ?>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
    <script src="../js/admin/nu-actief.js"></script>
</body>
</html>
