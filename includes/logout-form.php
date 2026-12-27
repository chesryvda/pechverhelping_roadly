<?php
// Afmeldknop: in de header van de admin (includes/header.php) en op het profiel van de klant en de pechverhelper.
// Afmelden is een POST-formulier met een CSRF-token, geen link: zo kan een andere site of een link in een mail het niet uitlokken.
// afmelden.php sluit de sessie af. De sessie moet gestart zijn (bootstrap.php bovenaan de pagina).
// Een andere stijl voor de knop? Zet vóór de include $logoutButtonClass, bv. 'button button--tertiary'.
include __DIR__ . '/csrf.php';

if (!isset($logoutButtonClass)) {
    $logoutButtonClass = 'header-link header-link--button';
}
?>
<form action="<?php echo htmlspecialchars($rootUrl . '/afmelden.php', ENT_QUOTES, 'UTF-8'); ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    <button class="<?php echo htmlspecialchars($logoutButtonClass, ENT_QUOTES, 'UTF-8'); ?>" type="submit">Afmelden</button>
</form>
