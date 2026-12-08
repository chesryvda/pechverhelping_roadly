<?php
// Gebruik op een pagina:
//   $role = 'klant';                  // of 'pechverhelper' of 'admin'
//   $footerIsAlwaysVisible = true;    // optioneel, alleen op de homepage
//   include __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../classes/View/Footer.php';

$footer = new Footer($role ?? '', $footerIsAlwaysVisible ?? false, basename($_SERVER['SCRIPT_NAME'] ?? ''));
?>
<footer class="<?php echo htmlspecialchars($footer->getCssClass(), ENT_QUOTES, 'UTF-8'); ?>">
    <div class="footer__inner">
        <div class="footer__brand">
            <img class="footer__logo" src="<?php echo htmlspecialchars($footer->getLogoUrl(), ENT_QUOTES, 'UTF-8'); ?>" alt="Roadly" width="113" height="32">
            <p class="footer__tagline"><?php echo htmlspecialchars($footer->getTagline(), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>

        <div class="footer__meta">
            <ul class="footer__links">
                <li>
                    <a class="footer__link" href="<?php echo htmlspecialchars($footer->getPrivacyUrl(), ENT_QUOTES, 'UTF-8'); ?>">Privacyvoorwaarden</a>
                </li>
                <?php if ($footer->isCustomerVersion()): ?>
                    <li>
                        <a class="footer__link" href="<?php echo htmlspecialchars($footer->getPhoneLink(), ENT_QUOTES, 'UTF-8'); ?>">
                            <img src="<?php echo htmlspecialchars($footer->getPhoneIconUrl(), ENT_QUOTES, 'UTF-8'); ?>" alt="" width="20" height="20">
                            Bel Roadly
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            <p class="footer__copyright">© <?php echo htmlspecialchars($footer->getYear(), ENT_QUOTES, 'UTF-8'); ?> Roadly</p>
        </div>
    </div>
</footer>
