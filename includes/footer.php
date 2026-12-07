<?php
// Gebruik op een pagina:
//   $role = 'klant';                  // of 'pechverhelper' of 'admin'
//   $footerIsAlwaysVisible = true;    // optioneel, alleen op de homepage
//   include __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../classes/Footer.php';

$footer = new Footer($role ?? '', $footerIsAlwaysVisible ?? false);
?>
<footer class="<?php echo $footer->getCssClass(); ?>">
    <div class="footer__inner">
        <div class="footer__brand">
            <img class="footer__logo" src="<?php echo $footer->getLogoUrl(); ?>" alt="Roadly" width="113" height="32">
            <p class="footer__tagline"><?php echo $footer->getTagline(); ?></p>
        </div>

        <div class="footer__meta">
            <ul class="footer__links">
                <li>
                    <a class="footer__link" href="<?php echo $footer->getPrivacyUrl(); ?>">Privacyvoorwaarden</a>
                </li>
                <?php if ($footer->isCustomerVersion()): ?>
                    <li>
                        <a class="footer__link" href="<?php echo $footer->getPhoneLink(); ?>">
                            <img src="<?php echo $footer->getPhoneIconUrl(); ?>" alt="" width="20" height="20">
                            Bel Roadly
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            <p class="footer__copyright">© <?php echo $footer->getYear(); ?> Roadly</p>
        </div>
    </div>
</footer>
