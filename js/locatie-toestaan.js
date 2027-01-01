// Knop "Locatie toestaan" na de registratie (klant/account-aangemaakt.php, PRD K1.5).
// De browser vraagt één keer of Roadly de locatie mag gebruiken. Bij pech melden hoeft de klant dat dan niet meer.
// De locatie zelf bewaren we hier niet: pech-melden.php zoekt ze opnieuw op het moment van de pech.
const locationButton = document.querySelector('#location-button');
const locationStatus = document.querySelector('#location-status');

function showLocationStatus(text) {
    // textContent toont de tekst als gewone tekst, nooit als HTML
    locationStatus.textContent = text;
    locationStatus.hidden = false;
}

if (locationButton && locationStatus) {
    locationButton.addEventListener('click', function () {
        if (!('geolocation' in navigator)) {
            showLocationStatus('Je browser kan je locatie niet delen. Bel Roadly als je pech hebt.');
            return;
        }

        locationButton.disabled = true;
        navigator.geolocation.getCurrentPosition(
            function () {
                showLocationStatus('Gelukt: je locatie staat aan. Meld je pech, dan vinden we je meteen.');
                locationButton.hidden = true;
            },
            function (error) {
                locationButton.disabled = false;
                // Code 1: de klant of de browser weigerde de toestemming
                if (error.code === 1) {
                    showLocationStatus('Je locatie staat uit. Zet ze aan in de instellingen van je browser: zonder locatie kan je geen pech melden.');
                } else {
                    showLocationStatus('We konden je locatie nu niet vinden. Probeer het opnieuw.');
                }
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    });
}
