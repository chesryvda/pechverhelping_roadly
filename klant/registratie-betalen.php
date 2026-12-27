<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Format;
use Roadly\Price;
include __DIR__ . '/../includes/csrf.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Word klant';
$headerBackPage = 'registratie-abonnement.php';

// Zonder de gegevens van stap 1 en stap 2 kan de klant hier niet verder
if (!isset($_SESSION['registration_customer']) || !isset($_SESSION['registration_vehicle'])) {
    header('Location: registratie-gegevens.php');
    exit;
}

// Nepdata: in KA2 bepaalt een klasse de toestand na de betaling.
// Toestanden (Figma):
//   'leeg'           K03  eerste keer op de pagina
//   'mislukt'        K03c de betaling is mislukt, er is niets afgeschreven
//   'niet-ontvangen' K03f de klant kwam terug van de betaalpagina zonder te betalen
$paymentState = 'leeg';

$paymentMethods = [
    ['value' => 'now', 'name' => 'Nu betalen', 'description' => 'Je gaat naar de betaalpagina.'],
    ['value' => 'invoice', 'name' => 'Met factuur', 'description' => 'Betaal binnen 30 dagen. Daarna kun je geen pech melden tot de factuur betaald is.'],
];

// Vaste prijzen uit Price, opgemaakt met Format
$order = [
    'planName' => 'Roadly Basis, 1 jaar',
    'priceExclVat' => Format::money(Price::getSubscriptionPrice()),
    'vat' => Format::money(Price::getVat(Price::getSubscriptionPrice())),
    'total' => Format::money(Price::withVat(Price::getSubscriptionPrice())),
];

$selectedMethod = 'now';
$message = '';
$messageType = '';
$error = '';

if ($paymentState === 'mislukt') {
    $message = 'Je betaling is niet gelukt. Er is niets afgeschreven. Probeer opnieuw of kies Met factuur.';
    $messageType = 'error';
}

if ($paymentState === 'niet-ontvangen') {
    $message = 'We hebben nog geen betaling ontvangen. Probeer opnieuw of kies Met factuur.';
    $messageType = 'warning';
}

if (!empty($_POST)) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $customer = $_SESSION['registration_customer'];
        $vehicle = $_SESSION['registration_vehicle'];

        // Zonder vinkje blijft dit leeg, en dan gooit de setter een Exception
        $privacyAcceptedAt = '';
        if (isset($_POST['privacy'])) {
            $privacyAcceptedAt = date('Y-m-d H:i:s');
        }
        $customer->setPrivacyAcceptedAt($privacyAcceptedAt);

        // Opnieuw controleren: iemand anders kan intussen dit e-mailadres of deze nummerplaat gebruikt hebben
        $customer->setEmail($customer->getEmail());
        $vehicle->setLicensePlate($vehicle->getLicensePlate());

        // Heeft de klant al een id, dan is hij al opgeslagen en lukte alleen het voertuig de vorige keer niet
        if ($customer->getId() === null) {
            $customer->save();
        }

        // Nu bestaat de klant, dus het voertuig kan aan hem gekoppeld worden
        $vehicle->setCustomerId($customer->getId());
        $vehicle->save();

        // Alles staat in de database: de gegevens zijn niet meer nodig in de sessie
        unset($_SESSION['registration_customer']);
        unset($_SESSION['registration_vehicle']);

        header('Location: account-aangemaakt.php');
        exit;
    } catch (PDOException $e) {
        // Databasefout: toon de technische melding niet aan de klant
        $error = 'Je account kon niet worden aangemaakt. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }

    // Fout: de gekozen betaalwijze blijft aangeduid
    if (isset($_POST['payment_method'])) {
        $selectedMethod = $_POST['payment_method'];
    }
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php if ($error !== '') echo 'Fout: '; ?>Betalen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="payment-title">
            <div class="progress">
                <p class="progress__label">Stap 3 van 3</p>
                <div class="progress__bar" aria-hidden="true">
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step progress__step--done"></span>
                </div>
            </div>

            <h1 id="payment-title">Betalen</h1>

            <?php if ($error !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php elseif ($message !== ''): ?>
                <div class="alert alert--<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <!-- Maakt de klant en het voertuig aan. De betaalwijze doet nog niets: het abonnement en de factuur komen in KA2. -->
            <form class="form__fields form__fields--compact" action="registratie-betalen.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form__fields form__fields--compact" role="radiogroup" aria-labelledby="payment-title">
                    <?php foreach ($paymentMethods as $method): ?>
                        <label class="choice-card">
                            <input class="choice-card__input" type="radio" name="payment_method" value="<?php echo htmlspecialchars($method['value'], ENT_QUOTES, 'UTF-8'); ?>"<?php if ($selectedMethod === $method['value']) echo ' checked'; ?>>
                            <span class="choice-card__content">
                                <span class="choice-card__top">
                                    <span><?php echo htmlspecialchars($method['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span><?php echo htmlspecialchars($order['total'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </span>
                                <span class="choice-card__text"><?php echo htmlspecialchars($method['description'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <dl class="summary summary--subtle">
                    <div class="summary__row">
                        <dt class="summary__label"><?php echo htmlspecialchars($order['planName'], ENT_QUOTES, 'UTF-8'); ?></dt>
                        <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars($order['priceExclVat'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">btw <?php echo htmlspecialchars(Price::getVatPercentage(), ENT_QUOTES, 'UTF-8'); ?>%</dt>
                        <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars($order['vat'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label summary__label--strong">Totaal</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($order['total'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                </dl>

                <p class="form__text">Je abonnement is meteen actief, ook als je met een factuur betaalt.</p>

                <label class="checkbox">
                    <input class="checkbox__input" type="checkbox" name="privacy" value="1" required>
                    <span class="checkbox__label">Ik ga akkoord met de privacyvoorwaarden</span>
                </label>

                <a class="button button--tertiary" href="privacy.php?terug=registratie">Lees de privacyvoorwaarden</a>

                <button class="button button--primary form__button" type="submit">Account aanmaken</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
