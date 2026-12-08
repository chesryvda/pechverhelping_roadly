<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';

// Staat niet als V-scherm in Figma: zelfde pagina als K00c, K00f en K00g ("Geldt voor klanten en pechverhelpers").
// Nepdata: later bepaalt een klasse de toestand na het versturen of na een klik op een oude link.
// Toestanden:
//   'leeg'          eerste keer op de pagina
//   'link-getoond'  de pagina toont de link zelf, er wordt geen mail verstuurd
//   'link-verlopen' de pechverhelper klikte op een link die ouder is dan 1 uur
$resetState = 'leeg';
$exampleEmail = 'kevin.claes@roadly.be';

// De teksten en de HTML staan in het gedeelde include, zodat klant en pechverhelper dezelfde pagina hebben
include __DIR__ . '/../includes/forgot-password-page.php';
