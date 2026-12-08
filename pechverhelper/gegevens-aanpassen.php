<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Gegevens aanpassen';
$headerBackPage = 'profiel.php';

// Staat niet in Figma: zelfde velden als V03 "Over jou", maar vanaf V08 Profiel.
// Personeelsnummer, bedrijfs-e-mail en bedrijfstelefoon staan er niet in: die beheert de admin.
// Verwerkt nog niets. Later controleert een klasse op de server: alle velden ingevuld,
// werkregio is 4 cijfers, en de pechverhelper past alleen zijn eigen account aan (uit de sessie, nooit uit de URL).
// Daarna gaat hij terug naar profiel.php.

// Nepdata: later haalt een klasse de gegevens van de aangemelde pechverhelper uit de database.
$helper = [
    'firstName' => 'Kevin',
    'lastName' => 'Claes',
    'postalCode' => '9000',
    // Uit helper_vehicle_types: deze types zijn al aangevinkt
    'vehicleTypes' => ['personenwagen', 'bestelwagen'],
];

// Codes zoals vehicle_types.vehicle_type in database/schema.sql
$vehicleTypeLabels = [
    'motorfiets' => 'Motorfiets',
    'personenwagen' => 'Personenwagen',
    'bestelwagen' => 'Bestelwagen',
    'camper' => 'Camper',
];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Gegevens aanpassen</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact">
            <h1>Gegevens aanpassen</h1>

            <form class="form__fields" action="gegevens-aanpassen.php" method="post">
                <div class="input">
                    <label class="input__label" for="first-name">Voornaam</label>
                    <div class="input__box">
                        <input class="input__control" id="first-name" name="first_name" type="text" autocomplete="given-name" value="<?php echo htmlspecialchars($helper['firstName'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="last-name">Familienaam</label>
                    <div class="input__box">
                        <input class="input__control" id="last-name" name="last_name" type="text" autocomplete="family-name" value="<?php echo htmlspecialchars($helper['lastName'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="postal-code">Werkregio (postcode)</label>
                    <div class="input__box">
                        <input class="input__control" id="postal-code" name="postal_code" type="text" inputmode="numeric" autocomplete="postal-code" pattern="[0-9]{4}" maxlength="4" value="<?php echo htmlspecialchars($helper['postalCode'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="postal-code-help" required>
                    </div>
                    <p class="input__hint" id="postal-code-help">Je ziet oproepen in en rond deze regio.</p>
                </div>

                <!-- Minstens één aanvinken kan HTML niet afdwingen: later controleert een klasse dat op de server -->
                <fieldset class="choice-tile-group" aria-describedby="vehicle-types-help">
                    <legend class="choice-tile-group__legend">Welke voertuigen kan je vervoeren?</legend>

                    <?php foreach ($vehicleTypeLabels as $vehicleType => $label): ?>
                        <label class="choice-tile">
                            <input class="choice-tile__input" type="checkbox" name="vehicle_types[]" value="<?php echo htmlspecialchars($vehicleType, ENT_QUOTES, 'UTF-8'); ?>"<?php if (in_array($vehicleType, $helper['vehicleTypes'], true)) echo ' checked'; ?>>
                            <span class="choice-tile__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <p class="input__hint" id="vehicle-types-help">Vink alles aan wat je kan vervoeren, minstens één. Je krijgt alleen oproepen voor deze types.</p>

                <button class="button button--primary button--large" type="submit">Wijzigingen opslaan</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
