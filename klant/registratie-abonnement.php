<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Word klant';
$headerBackPage = 'registratie-gegevens.php';

// Nepdata: later haalt een klasse de abonnementen en voertuigtypes uit de database en controleert ze het formulier.
$hasErrors = false;
// $hasErrors = true; // Haal // weg om de foutstaat K02b te zien

// Een abonnement dat nog niet beschikbaar is, toont "Binnenkort" en nooit een prijs
$plans = [
    ['value' => 'basis', 'name' => 'Roadly Basis', 'price' => "€\u{00A0}242 per jaar", 'description' => "3 oproepen per periode, daarna €\u{00A0}96,80 per oproep. Prijzen met btw.", 'isAvailable' => true],
    ['value' => 'plus', 'name' => 'Roadly Plus', 'price' => '', 'description' => '', 'isAvailable' => false],
    ['value' => 'gezin', 'name' => 'Roadly Gezin', 'price' => '', 'description' => '', 'isAvailable' => false],
];

$vehicleTypes = [
    'personenwagen' => 'Personenwagen',
    'bestelwagen' => 'Bestelwagen tot 3,5 ton',
    'motorfiets' => 'Motorfiets',
    'camper' => 'Camper tot 3,5 ton',
];

$formValues = ['plan' => 'basis', 'licensePlate' => '', 'vehicleType' => 'personenwagen', 'buildYear' => ''];
$errors = [];

if ($hasErrors) {
    $formValues = ['plan' => 'basis', 'licensePlate' => '1-ABC-234', 'vehicleType' => 'personenwagen', 'buildYear' => '2019'];
    $errors = ['licensePlate' => 'Deze nummerplaat hoort al bij een ander abonnement. Klopt dat niet? Bel Roadly.'];
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kies je abonnement - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="plan-title">
            <div class="progress">
                <p class="progress__label">Stap 2 van 3</p>
                <div class="progress__bar" aria-hidden="true">
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step"></span>
                </div>
            </div>

            <h1 id="plan-title">Kies je abonnement</h1>
            <p class="note">Alle velden zijn verplicht, tenzij anders vermeld.</p>

            <!-- Verwerkt nog niets: later controleert een klasse of de nummerplaat nog vrij is. Klopt alles, dan gaat de klant naar stap 3. -->
            <form class="form__fields form__fields--compact" action="registratie-abonnement.php" method="post">
                <div class="form__fields form__fields--compact" role="radiogroup" aria-labelledby="plan-title">
                    <?php foreach ($plans as $plan): ?>
                        <?php if ($plan['isAvailable']): ?>
                            <label class="choice-card">
                                <input class="choice-card__input" type="radio" name="plan" value="<?php echo htmlspecialchars($plan['value'], ENT_QUOTES, 'UTF-8'); ?>"<?php if ($formValues['plan'] === $plan['value']) echo ' checked'; ?>>
                                <span class="choice-card__content">
                                    <span class="choice-card__top">
                                        <span><?php echo htmlspecialchars($plan['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span><?php echo htmlspecialchars($plan['price'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </span>
                                    <span class="choice-card__text"><?php echo htmlspecialchars($plan['description'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </span>
                            </label>
                        <?php else: ?>
                            <label class="choice-card choice-card--disabled">
                                <input class="choice-card__input" type="radio" name="plan" value="<?php echo htmlspecialchars($plan['value'], ENT_QUOTES, 'UTF-8'); ?>" disabled>
                                <span class="choice-card__content">
                                    <span class="choice-card__top">
                                        <span><?php echo htmlspecialchars($plan['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span>Binnenkort</span>
                                    </span>
                                </span>
                            </label>
                            <button class="button button--secondary form__button" type="button" disabled>Binnenkort beschikbaar</button>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <p class="form__text">Je abonnement verlengt automatisch na een jaar. De verlenging kun je altijd uitzetten in je dashboard. Ongebruikte oproepen vervallen aan het einde van elke periode.</p>

                <h2>Je voertuig</h2>

                <div class="input">
                    <label class="input__label" for="license-plate">Nummerplaat</label>
                    <?php if (isset($errors['licensePlate'])): ?>
                        <div class="input__box input__box--error">
                            <input class="input__control" id="license-plate" name="license_plate" type="text" autocapitalize="characters" value="<?php echo htmlspecialchars($formValues['licensePlate'], ENT_QUOTES, 'UTF-8'); ?>" aria-invalid="true" aria-describedby="license-plate-hint" required>
                        </div>
                        <p class="input__hint input__hint--error" id="license-plate-hint">
                            <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                            <?php echo htmlspecialchars($errors['licensePlate'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    <?php else: ?>
                        <div class="input__box">
                            <input class="input__control" id="license-plate" name="license_plate" type="text" autocapitalize="characters" value="<?php echo htmlspecialchars($formValues['licensePlate'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="license-plate-hint" required>
                        </div>
                        <p class="input__hint" id="license-plate-hint">1 nummerplaat per abonnement. Je kunt ze 1 keer per periode wijzigen.</p>
                    <?php endif; ?>
                </div>

                <div class="input">
                    <label class="input__label" for="vehicle-type">Type voertuig</label>
                    <div class="input__box input__box--select">
                        <select class="input__control input__control--select" id="vehicle-type" name="vehicle_type" required>
                            <?php foreach ($vehicleTypes as $value => $label): ?>
                                <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"<?php if ($formValues['vehicleType'] === $value) echo ' selected'; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="build-year">Bouwjaar</label>
                    <div class="input__box">
                        <input class="input__control" id="build-year" name="build_year" type="text" inputmode="numeric" value="<?php echo htmlspecialchars($formValues['buildYear'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <button class="button button--primary form__button" type="submit">Volgende</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
