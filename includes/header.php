<?php
// Gebruik op een pagina:
//   $role = 'klant';                         // of 'pechverhelper' of 'admin'
//   $headerType = 'main';                    // 'public', 'login', 'main', 'sub' of 'main-sub'
//   $headerTitle = 'Pech melden';            // alleen bij 'sub' en 'main-sub'
//   $headerBackPage = 'dashboard.php';       // alleen bij 'sub' en 'main-sub'
//   include __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../classes/View/Header.php';

$header = new Header(
    $role ?? '',
    $headerType ?? '',
    basename($_SERVER['SCRIPT_NAME'] ?? ''),
    $headerTitle ?? '',
    $headerBackPage ?? ''
);
?>
<a class="skip-link" href="#main">Naar de inhoud</a>

<header class="site-header">
    <?php if ($header->showsPublicBar()): ?>
        <div class="app-bar app-bar--public">
            <div class="app-bar__inner">
                <a class="app-bar__logo-link" href="<?php echo htmlspecialchars($header->getPublicHomeUrl(), ENT_QUOTES, 'UTF-8'); ?>">
                    <img class="app-bar__logo" src="<?php echo htmlspecialchars($header->getLogoUrl(), ENT_QUOTES, 'UTF-8'); ?>" alt="Roadly home" width="113" height="32">
                </a>
                <a class="header-link" href="<?php echo htmlspecialchars($header->getLoginUrl(), ENT_QUOTES, 'UTF-8'); ?>">Aanmelden</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($header->showsMainBar()): ?>
        <div class="app-bar<?php echo $header->mainBarIsMobileOnly() ? ' app-bar--mobile-only' : ''; ?>">
            <div class="app-bar__inner">
                <?php if ($header->mainBarIsMobileOnly()): ?>
                    <a class="app-bar__logo-link" href="<?php echo htmlspecialchars($header->getHomeUrl(), ENT_QUOTES, 'UTF-8'); ?>">
                        <img class="app-bar__logo" src="<?php echo htmlspecialchars($header->getLogoUrl(), ENT_QUOTES, 'UTF-8'); ?>" alt="Roadly home" width="113" height="32">
                    </a>
                <?php else: ?>
                    <img class="app-bar__logo" src="<?php echo htmlspecialchars($header->getLogoUrl(), ENT_QUOTES, 'UTF-8'); ?>" alt="Roadly" width="113" height="32">
                <?php endif; ?>

                <div class="app-bar__end">
                    <?php if ($header->isCustomer()): ?>
                        <a class="header-link" href="<?php echo htmlspecialchars($header->getPhoneLink(), ENT_QUOTES, 'UTF-8'); ?>">
                            <img src="<?php echo htmlspecialchars($header->getPhoneIconUrl(), ENT_QUOTES, 'UTF-8'); ?>" alt="" width="20" height="20">
                            Bel Roadly
                        </a>
                        <p class="header-badge"><span class="visually-hidden">Nummerplaat </span><?php echo htmlspecialchars($header->getBadge(), ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php else: ?>
                        <?php if ($header->showsLogout()): ?>
                            <?php include __DIR__ . "/logout-form.php"; ?>
                        <?php endif; ?>
                        <p class="header-badge"><?php echo htmlspecialchars($header->getBadge(), ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($header->showsTopNav()): ?>
        <div class="top-nav">
            <div class="top-nav__inner">
                <div class="top-nav__brand">
                    <a class="app-bar__logo-link" href="<?php echo htmlspecialchars($header->getHomeUrl(), ENT_QUOTES, 'UTF-8'); ?>">
                        <img class="top-nav__logo" src="<?php echo htmlspecialchars($header->getLogoUrl(), ENT_QUOTES, 'UTF-8'); ?>" alt="Roadly home" width="113" height="32">
                    </a>
                    <?php if ($header->getRoleLabel() !== ''): ?>
                        <span class="top-nav__role"><?php echo htmlspecialchars($header->getRoleLabel(), ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                </div>

                <nav class="top-nav__menu" aria-label="Hoofdmenu">
                    <ul class="top-nav__list">
                        <?php foreach ($header->getLinks() as $link): ?>
                            <li>
                                <a class="top-nav__link<?php echo $link['isActive'] ? ' top-nav__link--active' : ''; ?>"
                                   href="<?php echo htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8'); ?>"
                                   <?php if ($link['isCurrentPage']): ?>aria-current="page"<?php elseif ($link['isActive']): ?>aria-current="true"<?php endif; ?>>
                                    <?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <div class="top-nav__end">
                    <?php if ($header->isCustomer()): ?>
                        <a class="header-link" href="<?php echo htmlspecialchars($header->getPhoneLink(), ENT_QUOTES, 'UTF-8'); ?>">
                            <img src="<?php echo htmlspecialchars($header->getPhoneIconUrl(), ENT_QUOTES, 'UTF-8'); ?>" alt="" width="20" height="20">
                            Bel Roadly
                        </a>
                        <p class="header-badge"><span class="visually-hidden">Nummerplaat </span><?php echo htmlspecialchars($header->getBadge(), ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php elseif ($header->isHelper()): ?>
                        <p class="top-nav__user"><?php echo htmlspecialchars($header->getHelperLabel(), ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php elseif ($header->showsLogout()): ?>
                        <?php include __DIR__ . "/logout-form.php"; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($header->showsTabBar()): ?>
        <!-- Tabbalk: staat in de HTML bij de header, maar de CSS zet hem vast onderaan het scherm -->
        <nav class="tab-bar" aria-label="Hoofdmenu">
            <ul class="tab-bar__list">
                <?php foreach ($header->getLinks() as $link): ?>
                    <li class="tab-bar__item">
                        <a class="tab-bar__link<?php echo $link['isActive'] ? ' tab-bar__link--active' : ''; ?>"
                           href="<?php echo htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8'); ?>"
                           <?php if ($link['isCurrentPage']): ?>aria-current="page"<?php elseif ($link['isActive']): ?>aria-current="true"<?php endif; ?>>
                            <?php echo $link['icon']; // Niet escapen: SVG-code uit onze eigen map assets/icons, geen invoer van een gebruiker ?>
                            <?php if ($link['shortLabel'] !== $link['label']): ?>
                                <!-- Kort label op het scherm, het volledige label voor schermlezers -->
                                <span class="tab-bar__label" aria-hidden="true"><?php echo htmlspecialchars($link['shortLabel'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="visually-hidden"><?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php else: ?>
                                <span class="tab-bar__label"><?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>

    <?php if ($header->showsSubBar()): ?>
        <div class="sub-bar">
            <div class="sub-bar__inner">
                <a class="header-link" href="<?php echo htmlspecialchars($header->getBackUrl(), ENT_QUOTES, 'UTF-8'); ?>">Terug</a>
                <p class="sub-bar__title"><?php echo htmlspecialchars($header->getTitle(), ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </div>
    <?php endif; ?>
</header>
