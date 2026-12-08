<?php

require_once __DIR__ . '/SitePath.php';
require_once __DIR__ . '/RoadlyContact.php';
require_once __DIR__ . '/Navigation.php';

// Bepaalt welke balken bovenaan een pagina staan (Figma: Appbalk, Topnavigatie, Header publiek).
//   'public'   homepage: logo en Aanmelden
//   'login'    aanmeldpagina van pechverhelper en admin: logo en een label
//   'main'     gewone pagina: appbalk op mobiel en tablet, topnavigatie op desktop
//   'sub'      tussenstap: "Terug" en een titel, op elk scherm
//   'main-sub' pech melden: "Terug" en een titel, op desktop met de topnavigatie erboven
class Header
{
    private const TYPES = ['public', 'login', 'main', 'sub', 'main-sub'];

    // Nepdata: later komen deze gegevens uit de sessie van de aangemelde gebruiker
    private const CUSTOMER_LICENSE_PLATE = '1-ABC-234';
    private const HELPER_NAME = 'Kevin Claes';
    private const HELPER_CODE = 'V-0142';

    private string $role;
    private string $type;
    private string $title;
    private string $backPage;
    private Navigation $navigation;

    public function __construct(string $role, string $type, string $currentPage, string $title = '', string $backPage = '')
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('Zet $headerType op "public", "login", "main", "sub" of "main-sub".');
        }

        if ($this->needsSubBar($type) && ($title === '' || $backPage === '')) {
            throw new InvalidArgumentException('Een tussenstap heeft $headerTitle en $headerBackPage nodig.');
        }

        $this->navigation = new Navigation($role, $currentPage);
        $this->role = $role;
        $this->type = $type;
        $this->title = $title;
        $this->backPage = $backPage;
    }

    public function showsPublicBar(): bool
    {
        return $this->type === 'public';
    }

    // De appbalk met logo. Bij 'main' alleen op mobiel en tablet, want op desktop staat de topnavigatie.
    public function showsMainBar(): bool
    {
        return $this->type === 'login' || $this->type === 'main';
    }

    public function mainBarIsMobileOnly(): bool
    {
        return $this->type === 'main';
    }

    public function showsTopNav(): bool
    {
        return $this->type === 'main' || $this->type === 'main-sub';
    }

    public function showsSubBar(): bool
    {
        return $this->needsSubBar($this->type);
    }

    // De tabbalk onderaan (mobiel en tablet). Niet bij tussenstappen en pech melden,
    // zodat de gebruiker zich op die ene taak focust (zoals in Figma).
    public function showsTabBar(): bool
    {
        return $this->type === 'main';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'klant';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isHelper(): bool
    {
        return $this->role === 'pechverhelper';
    }

    public function getLinks(): array
    {
        return $this->navigation->getLinks();
    }

    public function getHomeUrl(): string
    {
        return $this->navigation->getHomeUrl();
    }

    public function getBackUrl(): string
    {
        return $this->navigation->getPageUrl($this->backPage);
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    // Klein label naast het logo in de topnavigatie (de klant heeft er geen)
    public function getRoleLabel(): string
    {
        if ($this->isAdmin()) {
            return 'Admin';
        }

        return $this->isHelper() ? 'Pechverhelper' : '';
    }

    // Het kader rechts in de appbalk: nummerplaat, verhelpercode of rol
    public function getBadge(): string
    {
        if ($this->isCustomer()) {
            return self::CUSTOMER_LICENSE_PLATE;
        }

        // Nog niet aangemeld: je weet nog niet wie het is, dus toon de rol
        if ($this->type === 'login' || $this->isAdmin()) {
            return $this->getRoleLabel();
        }

        return self::HELPER_CODE;
    }

    public function getHelperLabel(): string
    {
        return self::HELPER_NAME . ' · ' . self::HELPER_CODE;
    }

    public function getLogoUrl(): string
    {
        return SitePath::url('assets/logo/roadly-logo-kobalt.svg');
    }

    public function getPublicHomeUrl(): string
    {
        return SitePath::url('klant/index.php');
    }

    public function getLoginUrl(): string
    {
        return SitePath::url('klant/aanmelden.php');
    }

    // Afmelden in de header: alleen voor een aangemelde admin (klant en pechverhelper melden af op hun profiel)
    public function showsLogout(): bool
    {
        return $this->isAdmin() && $this->type !== 'login';
    }

    // Er is nog geen afmeldpagina: het formulier post voorlopig naar het aanmeldscherm
    public function getLogoutUrl(): string
    {
        return $this->navigation->getPageUrl('aanmelden.php');
    }

    public function getPhoneLink(): string
    {
        return RoadlyContact::getPhoneLink();
    }

    public function getPhoneIconUrl(): string
    {
        return RoadlyContact::getPhoneIconUrl();
    }

    private function needsSubBar(string $type): bool
    {
        return $type === 'sub' || $type === 'main-sub';
    }
}
