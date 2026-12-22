<?php
// Afmeldknop in de header (appbalk en topnavigatie). Wordt geïncludeerd in includes/header.php, dat $headerLogoutUrl maakt.
// Afmelden is een POST-formulier, geen link: zo kan een andere site of een link in een mail het niet uitlokken.
// Later sluit een klasse op de server de sessie af en controleert ze een CSRF-token (PRD, Veiligheid).
?>
<form action="<?php echo htmlspecialchars($headerLogoutUrl, ENT_QUOTES, 'UTF-8'); ?>" method="post">
    <button class="header-link header-link--button" type="submit" name="action" value="logout">Afmelden</button>
</form>
