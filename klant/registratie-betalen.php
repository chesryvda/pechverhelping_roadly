<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Invoice;
use Roadly\Models\Subscription;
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

$paymentMethods = [
    ['value' => 'now', 'name' => 'Nu betalen', 'description' => 'Je gaat naar de betaalpagina.'],
    ['value' => 'invoice', 'name' => 'Met factuur', 'description' => 'Betaal binnen 30 dagen. Daarna kun je geen pech melden tot de factuur betaald is.'],
];

$customer = $_SESSION['registration_customer'];
$vehicle = $_SESSION['registration_vehicle'];

// De prijs volgt de kortingsregel. Een nieuwe klant heeft nog geen id en betaalt dus de volle prijs.
$price = Subscription::getPriceForCustomer($customer->getId());
$order = [
    'planName' => 'Roadly Basis, 1 jaar',
    'priceExclVat' => Format::money($price),
    'vat' => Format::money(Price::getVat($price)),
    'total' => Format::money(Price::withVat($price)),
];

$selectedMethod = 'now';
$message = '';
$error = '';

// De klant klikte op de betaalpagina op Annuleren (K03f)
if (isset($_GET['betaling']) && $_GET['betaling'] === 'geannuleerd') {
    $message = 'We hebben nog geen betaling ontvangen. Probeer opnieuw of kies Met factuur.';
}

if (!empty($_POST)) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        // "action" komt alleen van de knop Betalen op betalen.php
        $isPaid = isset($_POST['action']) && $_POST['action'] === 'pay';

        if ($isPaid) {
            $paymentMethod = 'now';
            // Het akkoord zit al in het object in de sessie. Ontbreekt het, dan gooit de setter een Exception.
            $customer->setPrivacyAcceptedAt($customer->getPrivacyAcceptedAt());
        } else {
            // De setter controleert de betaalwijze, voor er iets wordt opgeslagen
            $invoiceCheck = new Invoice();
            $invoiceCheck->setPaymentMethod(isset($_POST['payment_method']) ? $_POST['payment_method'] : '');
            $paymentMethod = $invoiceCheck->getPaymentMethod();

            // Zonder vinkje blijft dit leeg, en dan gooit de setter een Exception
            $privacyAcceptedAt = '';
            if (isset($_POST['privacy'])) {
                $privacyAcceptedAt = date('Y-m-d H:i:s');
            }
            $customer->setPrivacyAcceptedAt($privacyAcceptedAt);
        }

        // Opnieuw controleren: iemand anders kan intussen dit e-mailadres of deze nummerplaat gebruikt hebben
        $customer->setEmail($customer->getEmail());
        $vehicle->setLicensePlate($vehicle->getLicensePlate());

        // Nu betalen: eerst naar de betaalpagina, er wordt nog niets opgeslagen
        if ($paymentMethod === 'now' && !$isPaid) {
            header('Location: betalen.php');
            exit;
        }

        // Heeft de klant of het voertuig al een id, dan lukte een vorige poging maar half
        if ($customer->getId() === null) {
            $customer->save();
        }
        if ($vehicle->getId() === null) {
            $vehicle->setCustomerId($customer->getId());
            $vehicle->save();
        }

        $paidAt = null;
        if ($isPaid) {
            $paidAt = date('Y-m-d H:i:s');
        }
        $invoiceId = Subscription::createWithInvoice($vehicle->getId(), $price, $paymentMethod, $paidAt);

        // Alles staat in de database: de gegevens zijn niet meer nodig in de sessie.
        // account-aangemaakt.php heeft alleen de id van de factuur nodig.
        unset($_SESSION['registration_customer']);
        unset($_SESSION['registration_vehicle']);
        $_SESSION['registration_invoice_id'] = $invoiceId;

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
                <div class="alert alert--warning" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <!-- Met factuur: slaat alles op. Nu betalen: gaat eerst naar betalen.php. -->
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
