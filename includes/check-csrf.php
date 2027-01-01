<?php
// Controle van het CSRF-token (zie includes/csrf.php): hoort het formulier echt bij deze sessie?
// Zet dit als eerste regel in de try van een formulier, vóór er iets wordt opgeslagen:
//   try {
//       include __DIR__ . '/../includes/check-csrf.php';
//       ...
// Klopt het token niet, dan gooit het een Exception: de catch van de pagina toont de melding.
if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    throw new Exception('Je sessie is verlopen. Herlaad de pagina en probeer het opnieuw.');
}
