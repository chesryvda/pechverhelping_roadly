<?php

require_once __DIR__ . '/SitePath.php';

// Contactgegevens van Roadly op één plek, zodat header en footer hetzelfde nummer tonen.
class RoadlyContact
{
    // Nepnummer, hetzelfde als op pech-melden.php en fout.php
    private const PHONE_NUMBER = '+3290000000';

    public static function getPhoneLink(): string
    {
        return 'tel:' . self::PHONE_NUMBER;
    }

    public static function getPhoneIconUrl(): string
    {
        return SitePath::url('assets/icons/phone.svg');
    }
}
