<?php

require_once __DIR__ . '/SitePath.php';

// Bepaalt wat de footer toont. Klanten krijgen de klantvariant,
// pechverhelpers en admins de interne variant (Figma: Footer desktop, Type=Klant / Type=Intern).
class Footer
{
    private const ROLES = ['klant', 'pechverhelper', 'admin'];

    // Nepnummer, hetzelfde als op pech-melden.php en fout.php
    private const ROADLY_PHONE_LINK = '+3290000000';

    private string $role;
    private bool $isAlwaysVisible;

    // $isAlwaysVisible: true toont de footer ook op mobiel en tablet (alleen de homepage doet dat)
    public function __construct(string $role, bool $isAlwaysVisible = false)
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException('Zet $role op "klant", "pechverhelper" of "admin" vóór je de footer include.');
        }

        $this->role = $role;
        $this->isAlwaysVisible = $isAlwaysVisible;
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
        return SitePath::url('assets/icons/phone.svg');
    }

    public function getPrivacyUrl(): string
    {
        return SitePath::url('klant/privacy.php');
    }

    public function getPhoneLink(): string
    {
        return 'tel:' . self::ROADLY_PHONE_LINK;
    }

    public function getYear(): string
    {
        return date('Y');
    }
}
