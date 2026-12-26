// Toont op oproep.php een kaart met de locatie van de klant en die van de pechverhelper (PRD P3).
// Gebruikt showMap, addPin en askLocation uit js/kaart.js (van Brozy): oproep.php laadt dat bestand eerst.
// Je eigen speld schuift elke 30 seconden mee met je locatie.
// Let op: kaart.js en locatie.js draaien op dezelfde pagina, dus de namen hieronder zijn anders dan daar.

const secondsBetweenPinUpdates = 30;

// De locaties uit de database staan als data-attributen op de kaart in oproep.php
const callMapElement = document.querySelector('#call-map');
const customerLat = Number(callMapElement.dataset.customerLat);
const customerLng = Number(callMapElement.dataset.customerLng);

// Een kaart met een speld op de klant (showMap uit kaart.js)
const callMap = showMap(callMapElement, customerLat, customerLng);

// Jouw speld: nog null tot we je locatie kennen
let helperPin = null;

// Zet jouw speld op de kaart, of verplaatst ze als ze er al staat
function showHelperPin(latitude, longitude) {
    if (helperPin === null) {
        // addPin uit kaart.js. Het label "Jij" maakt het verschil met de speld van de klant.
        helperPin = addPin(callMap, latitude, longitude);
        helperPin.bindTooltip('Jij', { permanent: true });

        // Eén keer zoomen zodat beide spelden op de kaart passen (fitBounds is van Leaflet)
        callMap.fitBounds([[customerLat, customerLng], [latitude, longitude]], { padding: [40, 40], maxZoom: 16 });
    } else {
        // setLatLng verplaatst een speld die er al staat (Leaflet)
        helperPin.setLatLng([latitude, longitude]);
    }
}

// Je laatste locatie uit de database, als die er is
if (callMapElement.dataset.helperLat !== '') {
    showHelperPin(Number(callMapElement.dataset.helperLat), Number(callMapElement.dataset.helperLng));
}

// Elke 30 seconden je huidige locatie (askLocation uit kaart.js). Lukt dat niet, dan blijft de speld staan.
function updateHelperPin() {
    askLocation(showHelperPin, function () {
        console.warn('Je locatie is niet gevonden: je speld op de kaart blijft staan.');
    });
}

updateHelperPin();
setInterval(updateHelperPin, secondsBetweenPinUpdates * 1000);
