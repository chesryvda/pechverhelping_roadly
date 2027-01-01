<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Invoice;
use Roadly\Models\Subscription;
use Roadly\Models\Vehicle;
use Roadly\Format;
use Roadly\Price;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Alleen een aangemelde klant, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Verlengen';
$headerBackPage = 'abonnement.php';

// De aangemelde klant (ALG2)
$customerId = $_SESSION['user_id'];

$paymentMethods = [
    ['value' => 'now', 'name' => 'Nu betalen', 'description' => 'Je gaat naar de betaalpagina.'],
    ['value' => 'invoice', 'name' => 'Met factuur', 'description' => 'Betaal binnen 30 dagen. Daarna kun je geen pech melden tot de factuur betaald is.'],
];
$selectedMethod = 'now';
$message = '';
$error = '';

try {
    // getById() zoekt alleen bij deze klant: een voertuig van iemand anders geeft false
    $vehicle = false;
    if (isset($_GET['vehicle_id'])) {
        $vehicle = Vehicle::getById((int)$_GET['vehicle_id'], $customerId);
    }
    if (!$vehicle) {
        header('Location: fout.php');
        exit;
    }

    $vehicleId = $vehicle['vehicle_id'];
    $blockReason = Subscription::getRenewalBlockReason($vehicleId);
    $price = Subscription::getRenewalPrice($vehicleId, $customerId);
    $startDate = Subscription::getRenewalStartDate($vehicleId);
    $endDate = Subscription::getPeriodEndDate($startDate);
} catch (PDOException $e) {
    // Databasefout: toon de technische melding niet aan de klant
    error_log('verlengen.php: ' . $e->getMessage());
    header('Location: fout.php');
    exit;
}

// Twee keer op de knop geklikt: de eerste klik verlengde al
if (!empty($_POST) && $blockReason !== '' && isset($_SESSION['subscription_renewed'])) {
    header('Location: abonnement.php');
    exit;
}

// De klant klikte op de betaalpagina op Annuleren
if (isset($_GET['betaling']) && $_GET['betaling'] === 'geannuleerd') {
    $message = 'We hebben nog geen betaling ontvangen. Probeer opnieuw of kies Met factuur.';
}

if (!empty($_POST) && $blockReason === '') {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        // "action" komt alleen van de knop Betalen op betalen.php
        $isPaid = isset($_POST['action']) && $_POST['action'] === 'pay';
        $paymentMethod = 'now';
        if (!$isPaid) {
            // De setter controleert de betaalwijze, voor er iets wordt opgeslagen
            $invoiceCheck = new Invoice();
            $invoiceCheck->setPaymentMethod(isset($_POST['payment_method']) ? $_POST['payment_method'] : '');
            $paymentMethod = $invoiceCheck->getPaymentMethod();
        }

        // Nu betalen: eerst naar de betaalpagina, er wordt nog niets opgeslagen
        if ($paymentMethod === 'now' && !$isPaid) {
            header('Location: betalen.php?verlengen=' . (int)$vehicleId);
            exit;
        }

        $paidAt = null;
        if ($isPaid) {
            $paidAt = date('Y-m-d H:i:s');
        }
        Subscription::renewWithInvoice($vehicleId, $price, $paymentMethod, $paidAt);

        // abonnement.php toont de melding één keer
        $_SESSION['subscription_renewed'] = $vehicleId;
        header('Location: abonnement.php');
        exit;
    } catch (PDOException $e) {
        // Databasefout: toon de technische melding niet aan de klant
        error_log('verlengen.php: ' . $e->getMessage());
        $error = 'Je abonnement kon niet worden verlengd. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }

    // Fout: de gekozen betaalwijze blijft aangeduid
    if (isset($_POST['payment_method'])) {
        $selectedMethod = $_POST['payment_method'];
    }
}

$hasDiscount = $price < Price::getSubscriptionPrice();
$regularPrice = Format::money(Price::withVat(Price::getSubscriptionPrice()));
$order = [
    'planName' => 'Roadly Basis, 1 jaar',
    'priceExclVat' => Format::money($price),
    'vat' => Format::money(Price::getVat($price)),
    'total' => Format::money(Price::withVat($price)),
];
$periodRows = [
    'Voertuig' => $vehicle['license_plate'],
    'Nieuwe periode' => Format::date($startDate) . ' tot ' . Format::date($endDate),
    'Oproepen' => '3 nieuwe oproepen',
];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php if ($error !== '') echo 'Fout: '; ?>Abonnement verlengen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="renew-title">
            <h1 id="renew-title">Abonnement verlengen</h1>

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

            <?php if ($blockReason !== ''): ?>
                <div class="alert alert--info" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($blockReason, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <a class="button button--secondary form__button" href="abonnement.php">Terug naar abonnement</a>
            <?php else: ?>
            <!-- Met factuur: slaat alles op. Nu betalen: gaat eerst naar betalen.php. -->
            <form class="form__fields form__fields--compact" action="verlengen.php?vehicle_id=<?php echo htmlspecialchars($vehicleId, ENT_QUOTES, 'UTF-8'); ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <dl class="summary summary--outline">
                    <?php foreach ($periodRows as $label => $value): ?>
                        <div class="summary__row">
                            <dt class="summary__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></dt>
                            <dd class="summary__value"><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>

                <h2 id="payment-subtitle">Betalen</h2>
                <?php if ($hasDiscount): ?>
                    <p class="form__text">Je betaalt <?php echo htmlspecialchars($order['total'], ENT_QUOTES, 'UTF-8'); ?> in plaats van <?php echo htmlspecialchars($regularPrice, ENT_QUOTES, 'UTF-8'); ?>, omdat je voor je andere voertuig een abonnement van <?php echo htmlspecialchars($regularPrice, ENT_QUOTES, 'UTF-8'); ?> hebt.</p>
                <?php endif; ?>

                <div class="form__fields form__fields--compact" role="radiogroup" aria-labelledby="payment-subtitle">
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

                <button class="button button--primary form__button" type="submit">Abonnement verlengen</button>
                <a class="button button--secondary form__button" href="abonnement.php">Annuleren</a>
            </form>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
