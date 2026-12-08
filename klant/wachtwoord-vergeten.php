<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';

// Nepdata: later bepaalt een klasse de toestand na het versturen of na een klik op een oude link.
// Toestanden (Figma):
//   'leeg'          K00c eerste keer op de pagina
//   'link-getoond'  K00f de pagina toont de link zelf, er wordt geen mail verstuurd
//   'link-verlopen' K00g de klant klikte op een link die ouder is dan 1 uur
$resetState = 'leeg';
$exampleEmail = 'sofie.peeters@telenet.be';

// De teksten en de HTML staan in het gedeelde include, zodat klant en pechverhelper dezelfde pagina hebben
include __DIR__ . '/../includes/forgot-password-page.php';
