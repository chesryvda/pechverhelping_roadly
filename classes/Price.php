<?php
namespace Roadly;

// Alle vaste prijzen van Roadly op één plek (PRD §4), in euro zonder btw, zoals in de databank.
// Een prijs met btw reken je uit met withVat(), zodat de btw nergens apart getypt wordt.
class Price
{
    // Abonnement voor 1 voertuig, 1 jaar
    public static function getSubscriptionPrice()
    {
        return 200.00;
    }

    // Abonnement met korting (wanneer die geldt, beslist de klasse van het abonnement)
    public static function getDiscountSubscriptionPrice()
    {
        return 170.00;
    }

    // Een 4e of volgende oproep in dezelfde periode
    public static function getExtraCallPrice()
    {
        return 80.00;
    }

    // Wat een afgehandelde oproep (opgelost of garage) Roadly kost
    public static function getCallCost()
    {
        return 100.00;
    }

    public static function getVatPercentage()
    {
        return 21;
    }

    // De btw op een bedrag, bv. 42.00 op 200.00
    public static function getVat($amount)
    {
        return round($amount * Price::getVatPercentage() / 100, 2);
    }

    // Een bedrag met btw, bv. 242.00 voor 200.00
    public static function withVat($amount)
    {
        return $amount + Price::getVat($amount);
    }
}
