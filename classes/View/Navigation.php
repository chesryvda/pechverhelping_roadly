<?php

require_once __DIR__ . '/SitePath.php';

// De menulinks per rol en welke link actief is.
// Een subpagina hoort bij een sectie: op pech-melden.php blijft "Home" actief (zoals in Figma).
class Navigation
{
    public const ROLES = ['klant', 'pechverhelper', 'admin'];

    // Per rol: sectie => [label, pagina, icoon]. De map van de pagina is de naam van de rol.
    // Het icoon is assets/icons/nav-{icoon}.svg (Tabler, zoals in Figma).
    private const LINKS = [
        'klant' => [
            'home' => ['Home', 'dashboard.php', 'home'],
            'oproepen' => ['Oproepen', 'oproepen.php', 'list-details'],
            'abonnement' => ['Abonnement', 'abonnement.php', 'credit-card'],
            'profiel' => ['Profiel', 'profiel.php', 'user'],
        ],
        'pechverhelper' => [
            'inbox' => ['Inbox', 'inbox.php', 'inbox'],
            'oproep' => ['Mijn oproep', 'oproep.php', 'truck'],
            'profiel' => ['Profiel', 'profiel.php', 'user'],
        ],
        'admin' => [
            'dashboard' => ['Dashboard', 'dashboard.php', 'layout-dashboard'],
            'oproepen' => ['Oproepen', 'oproepen.php', 'list-details'],
            'klanten' => ['Klanten', 'klanten.php', 'users'],
            'verhelpers' => ['Pechverhelpers', 'pechverhelpers.php', 'truck'],
        ],
    ];

    // Kortere labels voor de tabbalk, waar 4 items naast elkaar op 360px moeten passen (zoals in Figma).
    // Een schermlezer leest nog altijd het volledige label voor.
    private const SHORT_LABELS = [
        'Pechverhelpers' => 'Verhelpers',
    ];

    // Pagina's die niet zelf in het menu staan, maar wel bij een sectie horen
    private const SUBPAGES = [
        'klant' => [
            'pech-melden.php' => 'home',
            'pech-bevestiging.php' => 'home',
            'account-aangemaakt.php' => 'home',
            'voertuig-wijzigen.php' => 'abonnement',
        ],
        'pechverhelper' => [
            'afsluiten.php' => 'oproep',
        ],
        'admin' => [
            'klant-detail.php' => 'klanten',
            'pechverhelper-detail.php' => 'verhelpers',
            'pechverhelper-toevoegen.php' => 'verhelpers',
        ],
    ];

    private string $role;
    private string $currentPage;

    public function __construct(string $role, string $currentPage)
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException('Zet $role op "klant", "pechverhelper" of "admin" vóór je de header include.');
        }

        $this->role = $role;
        $this->currentPage = $currentPage;
    }

    // Geeft per link: label, shortLabel (tabbalk), url, icon (SVG-code), isActive (sectie) en isCurrentPage (precies deze pagina)
    public function getLinks(): array
    {
        $activeSection = $this->getActiveSection();
        $links = [];

        foreach (self::LINKS[$this->role] as $section => [$label, $page, $icon]) {
            $links[] = [
                'label' => $label,
                'shortLabel' => self::SHORT_LABELS[$label] ?? $label,
                'url' => $this->getPageUrl($page),
                'icon' => $this->getIconSvg($icon),
                'isActive' => $section === $activeSection,
                'isCurrentPage' => $page === $this->currentPage,
            ];
        }

        return $links;
    }

    // De eerste link van het menu is de startpagina van de rol
    public function getHomeUrl(): string
    {
        $firstLink = array_values(self::LINKS[$this->role])[0];
        return $this->getPageUrl($firstLink[1]);
    }

    public function getPageUrl(string $page): string
    {
        return SitePath::url($this->role . '/' . $page);
    }

    // De SVG komt inline in de HTML, niet via <img>: alleen zo neemt het icoon
    // de tekstkleur van de link over (blauw als actief, grijs als niet actief)
    private function getIconSvg(string $icon): string
    {
        $iconPath = __DIR__ . '/../../assets/icons/nav-' . $icon . '.svg';

        return is_file($iconPath) ? file_get_contents($iconPath) : '';
    }

    private function getActiveSection(): ?string
    {
        foreach (self::LINKS[$this->role] as $section => [$label, $page]) {
            if ($page === $this->currentPage) {
                return $section;
            }
        }

        return self::SUBPAGES[$this->role][$this->currentPage] ?? null;
    }
}
