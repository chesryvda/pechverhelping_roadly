<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Helper;
use Roadly\Models\Assignment;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Alleen een aangemelde admin, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// De pechverhelper komt uit de link: pechverhelper-detail.php?id=… (de kolom helpers.helper_id).
// De cijfers komen uit dezelfde lijst als op pechverhelpers.php (Helper::getAllForAdmin, AD1).
$helper = false;
if (isset($_GET['id']) && ctype_digit($_GET['id'])) {
    foreach (Helper::getAllForAdmin() as $row) {
        if ($row['helper_id'] == $_GET['id']) {
            $helper = $row;
        }
    }
}
if (!$helper) {
    include __DIR__ . '/fout.php';
    exit;
}
$helperDetails = Helper::getById($helper['helper_id']);

$employeeNumber = $helper['employee_number'];
if ($employeeNumber === null) {
    $employeeNumber = '–';
}
$vehicleTypeLabels = Helper::getVehicleTypeLabels();
$vehicleTypeNames = [];
foreach (Helper::getVehicleTypes($helper['helper_id']) as $vehicleType) {
    $vehicleTypeNames[] = $vehicleTypeLabels[$vehicleType];
}
$availability = Helper::getAvailability($helper['shift_status'], $helper['active_calls']);

$helperName = $helper['first_name'] . ' ' . $helper['last_name'];

// De velden volgen Figma: A06 Pechverhelper toevoegen, V08 Profiel en V04 Inbox (beschikbaarheid).
// Geen werkregio meer (X-08). Elke rij heeft 1 veld, of 2 velden naast elkaar zoals in de registratie.
$helperSections = [
    [
        'title' => 'Gegevens',
        'rows' => [
            ['stackMobile' => true, 'fields' => [
                ['id' => 'first-name', 'label' => 'Voornaam', 'value' => $helper['first_name']],
                ['id' => 'last-name', 'label' => 'Familienaam', 'value' => $helper['last_name']],
            ]],
            ['fields' => [['id' => 'employee-number', 'label' => 'Personeelsnummer', 'value' => $employeeNumber]]],
            ['fields' => [['id' => 'email', 'label' => 'Bedrijfs-e-mail', 'value' => $helperDetails['email']]]],
            ['fields' => [['id' => 'phone', 'label' => 'Bedrijfstelefoon', 'value' => $helperDetails['phone']]]],
        ],
    ],
    [
        'title' => 'Werk',
        'rows' => [
            ['fields' => [['id' => 'account', 'label' => 'Account', 'value' => Helper::getAccountLabel($helper['is_active'])]]],
            ['fields' => [['id' => 'status', 'label' => 'Status', 'value' => Helper::getAvailabilityLabel($availability)]]],
            ['fields' => [['id' => 'vehicle-types', 'label' => 'Voertuigtypes', 'value' => implode(', ', $vehicleTypeNames)]]],
            ['fields' => [['id' => 'handled-calls', 'label' => 'Afgehandelde oproepen', 'value' => $helper['handled_calls']]]],
            ['fields' => [['id' => 'refusals-this-week', 'label' => 'Weigeringen deze week', 'value' => Assignment::countRefusalsThisWeek($helper['helper_id']) . ' van ' . Helper::getMaxRefusalsPerWeek()]]],
        ],
    ],
];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin pechverhelper <?php echo htmlspecialchars($helperName, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="helper-title">
            <h1 id="helper-title"><?php echo htmlspecialchars($helperName, ENT_QUOTES, 'UTF-8'); ?></h1>
            <p class="note">Alleen lezen. Gegevens aanpassen kan nog niet vanuit dit scherm.</p>

            <div class="form__fields form__fields--compact">
                <?php foreach ($helperSections as $section): ?>
                    <h2><?php echo htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8'); ?></h2>

                    <?php foreach ($section['rows'] as $row): ?>
                        <?php if (count($row['fields']) > 1): ?>
                            <div class="form__row<?php if (!empty($row['stackMobile'])) echo ' form__row--stack-mobile'; ?>">
                        <?php endif; ?>

                        <?php foreach ($row['fields'] as $field): ?>
                            <div class="input<?php if (!empty($field['small'])) echo ' form__field-small'; ?>">
                                <label class="input__label" for="<?php echo htmlspecialchars($field['id'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8'); ?></label>
                                <div class="input__box input__box--disabled">
                                    <input class="input__control" id="<?php echo htmlspecialchars($field['id'], ENT_QUOTES, 'UTF-8'); ?>" type="text" value="<?php echo htmlspecialchars($field['value'], ENT_QUOTES, 'UTF-8'); ?>" disabled>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if (count($row['fields']) > 1): ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>

            <a class="button button--secondary form__button" href="pechverhelpers.php">Terug naar pechverhelpers</a>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
