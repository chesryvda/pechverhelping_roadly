// Kaart en locatie voor Roadly, met Leaflet en de kaart van OpenStreetMap.
// Laad op de pagina eerst js/leaflet/leaflet.css en js/leaflet/leaflet.js, daarna dit bestand.
// showMap, addPin, findCity en askLocation zijn herbruikbaar: ook klant/dashboard.php en js/pechverhelper/oproep-kaart.js gebruiken ze.
// startReportLocation hoort bij klant/pech-melden.php.

const mapZoom = 16;

// Toont een kaart met een speld op de locatie, in het element mapElement.
// Geeft de kaart terug, zodat je er later een tweede speld bij kan zetten met addPin.
function showMap(mapElement, latitude, longitude) {
    // De tekst "Je locatie zoeken…" moet weg voor de kaart er komt
    mapElement.textContent = '';

    const map = L.map(mapElement).setView([latitude, longitude], mapZoom);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    addPin(map, latitude, longitude);
    return map;
}

function addPin(map, latitude, longitude) {
    return L.marker([latitude, longitude]).addTo(map);
}

// Zoekt straat, postcode en gemeente bij een locatie via Nominatim (OpenStreetMap).
// Geeft een Promise terug met { street, postalCode, city }. Nominatim staat max. 1 vraag per seconde toe.
function findCity(latitude, longitude) {
    const url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&accept-language=nl'
        + '&lat=' + encodeURIComponent(latitude)
        + '&lon=' + encodeURIComponent(longitude);

    return fetch(url)
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Nominatim gaf een fout.');
            }
            return response.json();
        })
        .then(function (result) {
            const address = result.address || {};
            return {
                street: address.road || '',
                postalCode: address.postcode || '',
                // Hoe groot de plaats is, bepaalt in welk veld de gemeente staat
                city: address.city || address.town || address.village || address.municipality || ''
            };
        });
}

// Vraagt de locatie van het toestel. onFound krijgt latitude en longitude, onError de fout van de browser.
function askLocation(onFound, onError) {
    if (!('geolocation' in navigator)) {
        onError({ code: 0 });
        return;
    }

    navigator.geolocation.getCurrentPosition(
        function (position) {
            onFound(position.coords.latitude, position.coords.longitude);
        },
        onError,
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
    );
}

// ---- Pech melden (klant/pech-melden.php) ----

let reportMap = null;

// Start bij het openen van de pagina: zoekt de locatie en laat elke knop Opnieuw zoeken opnieuw zoeken
function startReportLocation() {
    const retryButtons = document.querySelectorAll('.js-location-retry');
    retryButtons.forEach(function (button) {
        button.addEventListener('click', searchReportLocation);
    });

    searchReportLocation();
}

function searchReportLocation() {
    // Tijdens het zoeken kan je niet versturen en niet opnieuw zoeken (Nominatim: max. 1 vraag per seconde)
    document.querySelector('#report-submit').disabled = true;
    setRetryButtonsDisabled(true);

    askLocation(
        function (latitude, longitude) {
            // 6 cijfers na de komma, zoals DECIMAL(9,6) in de database
            const roundedLatitude = latitude.toFixed(6);
            const roundedLongitude = longitude.toFixed(6);

            findCity(roundedLatitude, roundedLongitude)
                .then(function (place) {
                    if (place.postalCode === '' || place.city === '') {
                        showLocationMissing('Je locatie is gevonden, maar de gemeente niet. Tik op Opnieuw zoeken.');
                        return;
                    }
                    showLocationFound(roundedLatitude, roundedLongitude, place);
                })
                .catch(function () {
                    showLocationMissing('We vinden de gemeente van je locatie nu niet. Controleer je verbinding en tik op Opnieuw zoeken.');
                });
        },
        function (error) {
            // Code 1: de klant (of de browser) geeft geen toestemming
            if (error.code === 1) {
                showLocationMissing('Zonder locatie kan je geen oproep doen. Je toestel deelt je locatie nu niet.');
            } else {
                showLocationMissing('Zonder locatie kan je geen oproep doen. We vinden je locatie nu niet.');
            }
        }
    );
}

// Vult de verborgen velden, toont de kaart en de gemeente, en zet de knop Pech melden aan
function showLocationFound(latitude, longitude, place) {
    document.querySelector('#latitude').value = latitude;
    document.querySelector('#longitude').value = longitude;
    document.querySelector('#street').value = place.street;
    document.querySelector('#postal-code').value = place.postalCode;
    document.querySelector('#city').value = place.city;

    document.querySelector('#location-missing').hidden = true;
    document.querySelector('#report-form').hidden = false;

    // Opnieuw zoeken: eerst de oude kaart weghalen
    if (reportMap !== null) {
        reportMap.remove();
    }
    const mapElement = document.querySelector('#report-map');
    reportMap = showMap(mapElement, latitude, longitude);
    mapElement.setAttribute('aria-label', 'Kaart met je locatie in ' + place.postalCode + ' ' + place.city);

    // Zonder straat staat de gemeente in de titel
    document.querySelector('#location-title').textContent = place.street || place.city;
    document.querySelector('#location-text').textContent = place.postalCode + ' ' + place.city;

    document.querySelector('#report-submit').disabled = false;
    setRetryButtonsDisabled(false);
}

// Verbergt het formulier en toont waarom er geen oproep kan, met de stappen om de locatie aan te zetten
function showLocationMissing(message) {
    document.querySelector('#location-missing-text').textContent = message;
    document.querySelector('#report-form').hidden = true;
    document.querySelector('#location-missing').hidden = false;
    setRetryButtonsDisabled(false);
}

function setRetryButtonsDisabled(isDisabled) {
    document.querySelectorAll('.js-location-retry').forEach(function (button) {
        button.disabled = isDisabled;
    });
}
