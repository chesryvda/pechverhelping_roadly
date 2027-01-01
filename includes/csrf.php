<?php
// CSRF-bescherming: zo kan een andere website geen formulier versturen in naam van de gebruiker.
// Dit bestand maakt één keer per sessie een geheim token in $_SESSION['csrf_token'].
// Het formulier stuurt dat token mee in een verborgen veld, en de pagina controleert het
// met includes/check-csrf.php voordat ze iets opslaat. Vereist session_start() (bootstrap.php).

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
