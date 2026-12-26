// Deelt de locatie van de pechverhelper zolang hij ingeklokt is (PRD P2).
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
