<?php
// Gebruik op een pagina:
//   $role = 'klant';                  // of 'pechverhelper' of 'admin'
//   $footerIsAlwaysVisible = true;    // optioneel, alleen op de homepage
//   include __DIR__ . '/../includes/footer.php';
//
// Klanten krijgen de klantversie, pechverhelpers en admins de interne versie
// (Figma: Footer desktop, Type=Klant / Type=Intern).
require_once __DIR__ . '/navigation.php';

$footerLogoUrl = $rootUrl . '/assets/logo/roadly-logo-kobalt.svg';
$footerPhoneIconUrl = $rootUrl . '/assets/icons/phone.svg';

if ($role === 'klant') {
    $footerTagline = 'Pechverhelping in Vlaanderen';
} else {
    $footerTagline = 'Roadly · intern';
}

// Alleen de homepage toont de footer ook op mobiel en tablet
$footerCssClass = 'footer';
if (isset($footerIsAlwaysVisible) && $footerIsAlwaysVisible) {
    $footerCssClass = 'footer footer--always-visible';
}

// Elke rol heeft een eigen privacypagina in zijn eigen map.
// Bij de klant gaat de sleutel van de huidige pagina mee (?terug=dashboard), zodat "Terug" hierheen keert.
$footerPrivacyUrl = $rootUrl . '/' . $role . '/privacy.php';
if ($role === 'klant') {
    $footerBackKey = array_search($currentPage, $customerBackPages);
    if ($footerBackKey !== false) {
        $footerPrivacyUrl = $footerPrivacyUrl . '?terug=' . $footerBackKey;
    }
}
?>
<footer class="<?php echo htmlspecialchars($footerCssClass, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="footer__inner">
        <div class="footer__brand">
            <img class="footer__logo" src="<?php echo htmlspecialchars($footerLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Roadly" width="113" height="32">
            <p class="footer__tagline"><?php echo htmlspecialchars($footerTagline, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>

        <div class="footer__meta">
            <ul class="footer__links">
                <li>
                    <a class="footer__link" href="<?php echo htmlspecialchars($footerPrivacyUrl, ENT_QUOTES, 'UTF-8'); ?>">Privacyvoorwaarden</a>
                </li>
                <?php if ($role === 'klant'): ?>
                    <li>
                        <a class="footer__link" href="<?php echo htmlspecialchars($roadlyTelLink, ENT_QUOTES, 'UTF-8'); ?>">
                            <img src="<?php echo htmlspecialchars($footerPhoneIconUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" width="20" height="20">
                            Bel Roadly
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            <p class="footer__copyright">© <?php echo htmlspecialchars(date('Y'), ENT_QUOTES, 'UTF-8'); ?> Roadly</p>
        </div>
    </div>
</footer>
<!-- Het oogje bij wachtwoordvelden (issue #69) -->
<script src="<?php echo htmlspecialchars($rootUrl . '/js/wachtwoord-tonen.js', ENT_QUOTES, 'UTF-8'); ?>"></script>
