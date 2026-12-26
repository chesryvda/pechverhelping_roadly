// Deelt de locatie van de pechverhelper en houdt het scherm aan zolang hij ingeklokt is (PRD P2).
// inbox.php laadt dit script alleen als hij ingeklokt is (beschikbaar of pauze).
// Elke 30 seconden stuurt het script de locatie naar locatie-opslaan.php, zonder de pagina te herladen.

const secondsBetweenUpdates = 30;

// Het CSRF-token staat in een verborgen veld in inbox.php
const csrfToken = document.querySelector('#csrf-token').value;

function sendLocation(position) {
    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('lat', position.coords.latitude);
    formData.append('lng', position.coords.longitude);

    fetch('locatie-opslaan.php', { method: 'POST', body: formData })
        .then(function (response) {
            if (!response.ok) {
                response.text().then(function (message) {
                    console.warn('Locatie niet opgeslagen: ' + message);
                });
            }
        })
        .catch(function () {
            console.warn('Locatie niet opgeslagen: geen verbinding met de server.');
        });
}

function shareLocation() {
    navigator.geolocation.getCurrentPosition(sendLocation, function () {
        console.warn('De browser geeft je locatie niet door.');
    });
}

// Kent de browser geen locatie, dan gebeurt er niets
if ('geolocation' in navigator) {
    shareLocation();
    setInterval(shareLocation, secondsBetweenUpdates * 1000);
}

// Vraagt de browser om het scherm niet uit te zetten (Wake Lock API)
function keepScreenOn() {
    navigator.wakeLock.request('screen')
        .then(function () {
            console.info('Het scherm blijft aan zolang je ingeklokt bent.');
        })
        .catch(function () {
            console.warn('Het scherm kan niet aan blijven.');
        });
}

// Kent de browser geen Wake Lock, dan gebeurt er niets
if ('wakeLock' in navigator) {
    keepScreenOn();

    // Ga je naar een ander tabblad, dan laat de browser het scherm los: vraag het opnieuw als je terugkomt
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            keepScreenOn();
        }
    });
}
