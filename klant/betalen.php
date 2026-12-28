<?php
// Nep-betaalpagina (K-14). Er wordt nooit echt geld afgeschreven. Twee gebruiken:
//   betalen.php               tijdens het registreren: "Betalen" post naar registratie-betalen.php, dat alles opslaat
//   betalen.php?factuur=5     een openstaande factuur van de klant betalen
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
$headerTitle = 'Betalen';

// Tijdelijk: later uit de sessie na het aanmelden
$customerId = 1;

$isInvoicePayment = isset($_GET['factuur']);
$invoice = false;
$error = '';
$amount = 0;
$description = '';

if ($isInvoicePayment) {
    $headerBackPage = 'abonnement.php';

    try {
        // getForCustomer() geeft alleen een factuur van deze klant: zo kan niemand via de URL bij een ander
        // is_string: via de URL kan iemand ook een array sturen (?factuur[]=1)
        if (is_string($_GET['factuur'])) {
            $invoice = Invoice::getForCustomer($_GET['factuur'], $customerId);
        }
        if (!$invoice) {
            throw new Exception('Deze factuur werd niet gevonden.');
        }

        $amount = $invoice['amount'];
        $description = 'Abonnement, factuur van ' . Format::date($invoice['invoice_date']);
        if ($invoice['call_id'] !== null) {
            $description = 'Extra oproep, factuur van ' . Format::date($invoice['invoice_date']);
        }

        if (!empty($_POST)) {
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
                throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
            }

            $paidInvoice = new Invoice();
            $paidInvoice->setId($invoice['invoice_id']);
            $paidInvoice->markPaid();

            header('Location: betalen.php?factuur=' . (int)$invoice['invoice_id']);
            exit;
        }
    } catch (PDOException $e) {
        // Databasefout: toon de technische melding niet aan de klant
        $error = 'De betaling lukt nu niet. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
} else {
    $headerBackPage = 'registratie-betalen.php';

    // Alleen bereikbaar na stap 3, met het akkoord op de privacyvoorwaarden
    if (!isset($_SESSION['registration_customer']) || !isset($_SESSION['registration_vehicle']) || $_SESSION['registration_customer']->getPrivacyAcceptedAt() === null) {
        header('Location: registratie-gegevens.php');
        exit;
    }

    $amount = Subscription::getPriceForCustomer($_SESSION['registration_customer']->getId());
    $description = 'Roadly Basis, 1 jaar';
}

$isPaid = $invoice && $invoice['paid_at'] !== null;
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php if ($error !== '') echo 'Fout: '; ?>Betaalpagina - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="pay-title">
            <h1 id="pay-title">Betaalpagina</h1>

            <?php if ($error !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($isPaid): ?>
                <div class="alert alert--success" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                    <p class="alert__text">Deze factuur is betaald.</p>
                </div>
            <?php endif; ?>

            <?php if ($description !== ''): ?>
                <dl class="summary summary--subtle">
                    <div class="summary__row">
                        <dt class="summary__label"><?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?></dt>
                        <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars(Format::money($amount), ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">btw <?php echo htmlspecialchars(Price::getVatPercentage(), ENT_QUOTES, 'UTF-8'); ?>%</dt>
                        <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars(Format::money(Price::getVat($amount)), ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label summary__label--strong">Totaal</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars(Format::money(Price::withVat($amount)), ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                </dl>

                <?php if (!$isPaid): ?>
                    <p class="form__text">Dit is een testbetaling: er wordt geen geld afgeschreven.</p>

                    <form class="form__fields form__fields--compact" action="<?php echo htmlspecialchars($isInvoicePayment ? 'betalen.php?factuur=' . (int)$invoice['invoice_id'] : 'registratie-betalen.php', ENT_QUOTES, 'UTF-8'); ?>" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button class="button button--primary form__button" type="submit" name="action" value="pay">Betalen</button>
                        <a class="button button--secondary form__button" href="<?php echo htmlspecialchars($isInvoicePayment ? 'abonnement.php' : 'registratie-betalen.php?betaling=geannuleerd', ENT_QUOTES, 'UTF-8'); ?>">Annuleren</a>
                    </form>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($isPaid): ?>
                <a class="button button--secondary form__button" href="abonnement.php">Naar je abonnement</a>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
