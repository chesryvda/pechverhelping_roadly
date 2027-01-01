<?php
// Gebruik op een pagina:
//   $role = 'klant';                         // of 'pechverhelper' of 'admin'
//   $headerType = 'main';                    // 'public', 'login', 'main', 'sub' of 'main-sub'
//   $headerTitle = 'Pech melden';            // alleen bij 'sub' en 'main-sub'
//   $headerBackPage = 'dashboard.php';       // alleen bij 'sub' en 'main-sub'
//   include __DIR__ . '/../includes/header.php';
//
// Welke balken bovenaan staan (Figma: Appbalk, Topnavigatie, Header publiek):
//   'public'   homepage: logo en Aanmelden
//   'login'    aanmeldpagina van pechverhelper en admin: logo en een label
//   'main'     gewone pagina: appbalk op mobiel en tablet, topnavigatie op desktop, tabbalk onderaan
//   'sub'      tussenstap: "Terug" en een titel, op elk scherm
//   'main-sub' pech melden: "Terug" en een titel, op desktop met de topnavigatie erboven
require_once __DIR__ . '/navigation.php';
use Roadly\Models\Vehicle;
use Roadly\Models\Helper;

// Wie aangemeld is (ALG2): de klant ziet de nummerplaat van zijn eerste auto, de pechverhelper zijn naam en personeelsnummer.
// Op een aanmeldpagina of zonder aanmelding blijven ze leeg.
$headerLicensePlate = '';
$headerHelperName = '';
$headerHelperCode = '';
if ($headerType !== 'public' && $headerType !== 'login' && isset($_SESSION['role'], $_SESSION['user_id']) && $_SESSION['role'] === $role) {
    if ($role === 'klant') {
        $headerVehicles = Vehicle::getByCustomerId($_SESSION['user_id']);
        if (!empty($headerVehicles)) {
            $headerLicensePlate = $headerVehicles[0]['license_plate'];
        }
    }
    if ($role === 'pechverhelper') {
        $headerHelper = Helper::getById($_SESSION['user_id']);
        if ($headerHelper) {
            $headerHelperName = $headerHelper['first_name'] . ' ' . $headerHelper['last_name'];
            // Een oude pechverhelper kan nog geen personeelsnummer hebben (NULL)
            if ($headerHelper['employee_number'] !== null) {
                $headerHelperCode = $headerHelper['employee_number'];
            }
        }
    }
}

$headerLogoUrl = $rootUrl . '/assets/logo/roadly-logo-kobalt.svg';
$headerPhoneIconUrl = $rootUrl . '/assets/icons/phone.svg';
$headerHomeUrl = $rootUrl . '/' . $role . '/' . $homePages[$role];

if (isset($headerBackPage)) {
    $headerBackUrl = $rootUrl . '/' . $role . '/' . $headerBackPage;
}

// Klein label naast het logo in de topnavigatie (de klant heeft er geen)
$headerRoleLabel = '';
if ($role === 'admin') {
    $headerRoleLabel = 'Admin';
}
if ($role === 'pechverhelper') {
    $headerRoleLabel = 'Pechverhelper';
}

// Het kader rechts in de appbalk: nummerplaat, verhelpercode of rol.
// Nog niet aangemeld (login): je weet nog niet wie het is, dus toon de rol.
if ($role === 'klant') {
    $headerBadge = $headerLicensePlate;
} elseif ($headerType === 'login' || $role === 'admin') {
    $headerBadge = $headerRoleLabel;
} else {
    $headerBadge = $headerHelperCode;
}

// Afmelden in de header: alleen voor een aangemelde admin (klant en pechverhelper melden af op hun profiel)
$headerShowsLogout = $role === 'admin' && $headerType !== 'login';

// Welke sectie van het menu actief is: de pagina zelf, of de sectie waar de subpagina bij hoort
$headerActiveSection = '';
foreach ($navigationLinks[$role] as $navSection => $navItem) {
    if ($navItem[1] === $currentPage) {
        $headerActiveSection = $navSection;
    }
}
if ($headerActiveSection === '' && isset($subpages[$role][$currentPage])) {
    $headerActiveSection = $subpages[$role][$currentPage];
}

// De links van het menu, klaar voor de HTML
$headerLinks = [];
foreach ($navigationLinks[$role] as $navSection => $navItem) {
    $navLabel = $navItem[0];
    $navPage = $navItem[1];
    $navIcon = $navItem[2];

    $navShortLabel = $navLabel;
    if (isset($shortLabels[$navLabel])) {
        $navShortLabel = $shortLabels[$navLabel];
    }

    $headerLinks[] = [
        'label' => $navLabel,
        'shortLabel' => $navShortLabel,
        'url' => $rootUrl . '/' . $role . '/' . $navPage,
        // De SVG komt inline in de HTML, niet via <img>: alleen zo neemt het icoon
        // de tekstkleur van de link over (blauw als actief, grijs als niet actief)
        'icon' => file_get_contents(__DIR__ . '/../assets/icons/nav-' . $navIcon . '.svg'),
        'isActive' => $navSection === $headerActiveSection,
        'isCurrentPage' => $navPage === $currentPage,
    ];
}
?>
<a class="skip-link" href="#main">Naar de inhoud</a>

<header class="site-header">
    <?php if ($headerType === 'public'): ?>
        <div class="app-bar app-bar--public">
            <div class="app-bar__inner">
                <a class="app-bar__logo-link" href="<?php echo htmlspecialchars($rootUrl . '/klant/index.php', ENT_QUOTES, 'UTF-8'); ?>">
                    <img class="app-bar__logo" src="<?php echo htmlspecialchars($headerLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Roadly home" width="113" height="32">
                </a>
                <a class="header-link" href="<?php echo htmlspecialchars($rootUrl . '/klant/aanmelden.php', ENT_QUOTES, 'UTF-8'); ?>">Aanmelden</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($headerType === 'login' || $headerType === 'main'): ?>
        <div class="app-bar<?php echo htmlspecialchars($headerType === 'main' ? ' app-bar--mobile-only' : '', ENT_QUOTES, 'UTF-8'); ?>">
            <div class="app-bar__inner">
                <?php if ($headerType === 'main'): ?>
                    <a class="app-bar__logo-link" href="<?php echo htmlspecialchars($headerHomeUrl, ENT_QUOTES, 'UTF-8'); ?>">
                        <img class="app-bar__logo" src="<?php echo htmlspecialchars($headerLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Roadly home" width="113" height="32">
                    </a>
                <?php else: ?>
                    <img class="app-bar__logo" src="<?php echo htmlspecialchars($headerLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Roadly" width="113" height="32">
                <?php endif; ?>

                <div class="app-bar__end">
                    <?php if ($role === 'klant'): ?>
                        <a class="header-link" href="<?php echo htmlspecialchars($roadlyTelLink, ENT_QUOTES, 'UTF-8'); ?>">
                            <img src="<?php echo htmlspecialchars($headerPhoneIconUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" width="20" height="20">
                            Bel Roadly
                        </a>
                        <?php if ($headerBadge !== ''): ?>
                            <p class="header-badge"><span class="visually-hidden">Nummerplaat </span><?php echo htmlspecialchars($headerBadge, ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($headerShowsLogout): ?>
                            <?php include __DIR__ . "/logout-form.php"; ?>
                        <?php endif; ?>
                        <?php if ($headerBadge !== ''): ?>
                            <p class="header-badge"><?php echo htmlspecialchars($headerBadge, ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($headerType === 'main' || $headerType === 'main-sub'): ?>
        <div class="top-nav">
            <div class="top-nav__inner">
                <div class="top-nav__brand">
                    <a class="app-bar__logo-link" href="<?php echo htmlspecialchars($headerHomeUrl, ENT_QUOTES, 'UTF-8'); ?>">
                        <img class="top-nav__logo" src="<?php echo htmlspecialchars($headerLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Roadly home" width="113" height="32">
                    </a>
                    <?php if ($headerRoleLabel !== ''): ?>
                        <span class="top-nav__role"><?php echo htmlspecialchars($headerRoleLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                </div>

                <nav class="top-nav__menu" aria-label="Hoofdmenu">
                    <ul class="top-nav__list">
                        <?php foreach ($headerLinks as $navLink): ?>
                            <li>
                                <a class="top-nav__link<?php echo htmlspecialchars($navLink['isActive'] ? ' top-nav__link--active' : '', ENT_QUOTES, 'UTF-8'); ?>"
                                   href="<?php echo htmlspecialchars($navLink['url'], ENT_QUOTES, 'UTF-8'); ?>"
                                   <?php if ($navLink['isCurrentPage']): ?>aria-current="page"<?php elseif ($navLink['isActive']): ?>aria-current="true"<?php endif; ?>>
                                    <?php echo htmlspecialchars($navLink['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <div class="top-nav__end">
                    <?php if ($role === 'klant'): ?>
                        <a class="header-link" href="<?php echo htmlspecialchars($roadlyTelLink, ENT_QUOTES, 'UTF-8'); ?>">
                            <img src="<?php echo htmlspecialchars($headerPhoneIconUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" width="20" height="20">
                            Bel Roadly
                        </a>
                        <?php if ($headerBadge !== ''): ?>
                            <p class="header-badge"><span class="visually-hidden">Nummerplaat </span><?php echo htmlspecialchars($headerBadge, ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>
                    <?php elseif ($role === 'pechverhelper'): ?>
                        <?php if ($headerHelperName !== ''): ?>
                            <p class="top-nav__user"><?php echo htmlspecialchars($headerHelperName, ENT_QUOTES, 'UTF-8'); ?><?php if ($headerHelperCode !== ''): ?> · <?php echo htmlspecialchars($headerHelperCode, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></p>
                        <?php endif; ?>
                    <?php elseif ($headerShowsLogout): ?>
                        <?php include __DIR__ . "/logout-form.php"; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($headerType === 'main'): ?>
        <!-- Tabbalk: staat in de HTML bij de header, maar de CSS zet hem vast onderaan het scherm -->
        <nav class="tab-bar" aria-label="Hoofdmenu">
            <ul class="tab-bar__list">
                <?php foreach ($headerLinks as $navLink): ?>
                    <li class="tab-bar__item">
                        <a class="tab-bar__link<?php echo htmlspecialchars($navLink['isActive'] ? ' tab-bar__link--active' : '', ENT_QUOTES, 'UTF-8'); ?>"
                           href="<?php echo htmlspecialchars($navLink['url'], ENT_QUOTES, 'UTF-8'); ?>"
                           <?php if ($navLink['isCurrentPage']): ?>aria-current="page"<?php elseif ($navLink['isActive']): ?>aria-current="true"<?php endif; ?>>
                            <?php echo $navLink['icon']; // Niet escapen: SVG-code uit onze eigen map assets/icons, geen invoer van een gebruiker ?>
                            <?php if ($navLink['shortLabel'] !== $navLink['label']): ?>
                                <!-- Kort label op het scherm, het volledige label voor schermlezers -->
                                <span class="tab-bar__label" aria-hidden="true"><?php echo htmlspecialchars($navLink['shortLabel'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="visually-hidden"><?php echo htmlspecialchars($navLink['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php else: ?>
                                <span class="tab-bar__label"><?php echo htmlspecialchars($navLink['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>

    <?php if ($headerType === 'sub' || $headerType === 'main-sub'): ?>
        <div class="sub-bar">
            <div class="sub-bar__inner">
                <a class="header-link" href="<?php echo htmlspecialchars($headerBackUrl, ENT_QUOTES, 'UTF-8'); ?>">Terug</a>
                <p class="sub-bar__title"><?php echo htmlspecialchars($headerTitle, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </div>
    <?php endif; ?>
</header>
