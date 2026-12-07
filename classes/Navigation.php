<?php

require_once __DIR__ . '/SitePath.php';

// De menulinks per rol en welke link actief is.
// Een subpagina hoort bij een sectie: op pech-melden.php blijft "Home" actief (zoals in Figma).
class Navigation
{
    public const ROLES = ['klant', 'pechverhelper', 'admin'];

    // Per rol: sectie => [label, pagina]. De map van de pagina is de naam van de rol.
    private const LINKS = [
        'klant' => [
            'home' => ['Home', 'dashboard.php'],
            'oproepen' => ['Oproepen', 'oproepen.php'],
            'abonnement' => ['Abonnement', 'abonnement.php'],
            'profiel' => ['Profiel', 'profiel.php'],
        ],
        'pechverhelper' => [
            'inbox' => ['Inbox', 'inbox.php'],
            'oproep' => ['Mijn oproep', 'oproep.php'],
            'profiel' => ['Profiel', 'profiel.php'],
        ],
        'admin' => [
            'dashboard' => ['Dashboard', 'dashboard.php'],
            'oproepen' => ['Oproepen', 'oproepen.php'],
            'klanten' => ['Klanten', 'klanten.php'],
            'verhelpers' => ['Verhelpers', 'pechverhelpers.php'],
        ],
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

    // Geeft per link: label, url, isActive (sectie) en isCurrentPage (precies deze pagina)
    public function getLinks(): array
    {
        $activeSection = $this->getActiveSection();
        $links = [];

        foreach (self::LINKS[$this->role] as $section => [$label, $page]) {
            $links[] = [
                'label' => $label,
                'url' => $this->getPageUrl($page),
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
