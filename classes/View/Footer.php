<?php

require_once __DIR__ . '/SitePath.php';
require_once __DIR__ . '/RoadlyContact.php';
require_once __DIR__ . '/Navigation.php';

// Bepaalt wat de footer toont. Klanten krijgen de klantvariant,
// pechverhelpers en admins de interne variant (Figma: Footer desktop, Type=Klant / Type=Intern).
class Footer
{
    private const ROLES = ['klant', 'pechverhelper', 'admin'];

    private string $role;
    private bool $isAlwaysVisible;
    private string $currentPage;

    // $isAlwaysVisible: true toont de footer ook op mobiel en tablet (alleen de homepage doet dat)
    // $currentPage: de pagina waarop de footer staat, zodat "Terug" op privacy daarheen terugkeert
    public function __construct(string $role, bool $isAlwaysVisible = false, string $currentPage = '')
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException('Zet $role op "klant", "pechverhelper" of "admin" vóór je de footer include.');
        }

        $this->role = $role;
        $this->isAlwaysVisible = $isAlwaysVisible;
        $this->currentPage = $currentPage;
    }

    public function isCustomerVersion(): bool
    {
        return $this->role === 'klant';
    }

    public function getTagline(): string
    {
        return $this->isCustomerVersion() ? 'Pechverhelping in Vlaanderen' : 'Roadly · intern';
    }

    public function getCssClass(): string
    {
        return $this->isAlwaysVisible ? 'footer footer--always-visible' : 'footer';
    }

    public function getLogoUrl(): string
    {
        return SitePath::url('assets/logo/roadly-logo-kobalt.svg');
    }

    public function getPhoneIconUrl(): string
    {
        return RoadlyContact::getPhoneIconUrl();
    }

    // Elke rol heeft een eigen privacypagina in zijn eigen map, met de juiste footer en "Terug".
    // Alleen bij de klant gaat de sleutel van de huidige pagina mee (?terug=dashboard).
    public function getPrivacyUrl(): string
    {
        $privacyUrl = SitePath::url($this->role . '/privacy.php');
        $backKey = $this->isCustomerVersion() ? Navigation::getCustomerBackKey($this->currentPage) : '';

        if ($backKey === '') {
            return $privacyUrl;
        }

        return $privacyUrl . '?' . http_build_query(['terug' => $backKey]);
    }

    public function getPhoneLink(): string
    {
        return RoadlyContact::getPhoneLink();
    }

    public function getYear(): string
    {
        return date('Y');
    }
}
