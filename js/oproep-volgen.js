// Volgt de lopende oproep(en) op het dashboard zonder de pagina te herladen (PRD K3, issue #60).
// Elke 5 seconden vraagt het script aan oproep-status.php hoe het met je oproepen staat.
// Elk blok met data-call-id hoort bij één oproep. Daarbinnen zoekt het script de stukken met een js-klasse.
// Laad eerst js/leaflet/leaflet.js en js/kaart.js (showMap en addPin).

const secondsBetweenRefreshes = 5;

// Per oproep (sleutel = call_id): het blok, de status op het scherm, de kaart en de speld van de pechverhelper
const followedCalls = {};

// Zo gaat de pagina maar één keer opnieuw laden, ook als er nog een antwoord onderweg was
let isReloading = false;

// Start bij het openen van het dashboard
function startFollowingCalls() {
    document.querySelectorAll('[data-call-id]').forEach(function (callElement) {
        followedCalls[callElement.dataset.callId] = {
            element: callElement,
            status: callElement.dataset.status,
            map: null,
            helperPin: null,
            helperLat: null,
            helperLng: null
        };
    });

    // Meteen één keer, zodat de kaart en het aankomstuur er direct staan. Daarna om de 5 seconden.
    refreshCalls();
    setInterval(refreshCalls, secondsBetweenRefreshes * 1000);
}

// Vraagt de status aan de server
function refreshCalls() {
    fetch('oproep-status.php')
        .then(function (response) {
            // Code 500 of een andere fout: naar catch hieronder
            if (!response.ok) {
                throw new Error('De status kon niet worden opgehaald.');
            }
            return response.json();
        })
        .then(function (liveStatus) {
            document.querySelector('#last-update').textContent = liveStatus.updatedAt;
            document.querySelector('#refresh-error').hidden = true;
            showCalls(liveStatus.calls);
        })
        .catch(function () {
            // Geen verbinding of een fout op de server: we proberen het over 5 seconden opnieuw
            document.querySelector('#refresh-error').hidden = false;
        });
}

// Zoekt voor elke oproep op het scherm de nieuwe gegevens
function showCalls(calls) {
    for (const callId in followedCalls) {
        const call = calls.find(function (liveCall) {
            return String(liveCall.callId) === callId;
        });

        // Niet meer bij de lopende oproepen: opgelost, garage of geannuleerd.
        // Eén keer opnieuw laden, met de oproep erbij: het dashboard toont dan hoe ze afliep (K09).
        // Daarna staat deze oproep niet meer op de pagina, dus dit gebeurt niet opnieuw.
        if (call === undefined) {
            if (!isReloading) {
                isReloading = true;
                window.location.href = 'dashboard.php?afgesloten=' + encodeURIComponent(callId);
            }
            return;
        }

        showCall(followedCalls[callId], call);
    }
}

// Past het blok van één oproep aan. textContent toont alles als gewone tekst, nooit als HTML (geen XSS).
function showCall(followedCall, call) {
    const callElement = followedCall.element;

    // Badge: de oude kleur weg, de nieuwe erbij
    const badge = callElement.querySelector('.js-call-badge');
    badge.classList.remove('badge--' + followedCall.status);
    badge.classList.add('badge--' + call.status);
    badge.textContent = call.statusLabel;

    callElement.querySelector('.js-call-text').textContent = call.text;

    // Het extra stuk tekst dat bij de status hoort (alleen met 1 voertuig)
    callElement.querySelectorAll('[data-phase-extra]').forEach(function (extraText) {
        extraText.hidden = extraText.dataset.phaseExtra !== call.status;
    });

    // De 2 tellers (alleen met 1 voertuig)
    callElement.querySelectorAll('.js-counter').forEach(function (counter, index) {
        counter.querySelector('.counter-tile__value').textContent = call.counters[index].value;
        counter.querySelector('.counter-tile__label').textContent = call.counters[index].label;
    });

    // Nieuwe status: de melding blijft staan tot de volgende verandering
    if (call.status !== followedCall.status) {
        const newStatus = callElement.querySelector('.js-new-status');
        newStatus.querySelector('.alert__text').textContent = call.newStatusText;
        newStatus.hidden = false;
    }

    callElement.querySelector('.js-long-wait').hidden = !call.isLongWait;

    // Wachten of toegewezen: annuleren. Onderweg of bezig: de pechverhelper, de kaart en bellen.
    const canCancel = call.status === 'wachten' || call.status === 'toegewezen';
    setHidden(callElement, '.js-cancel-block', !canCancel);
    setHidden(callElement, '.js-helper-block', call.helper === null);

    // Het aankomstuur alleen bij onderweg. Zonder locatie van de pechverhelper staat er "volgt".
    callElement.querySelector('.js-arrival-block').hidden = call.status !== 'onderweg';

    if (call.helper !== null) {
        showHelper(followedCall, call);
    }

    followedCall.status = call.status;
}

// Toont of verbergt alle stukken met deze klasse in het blok
function setHidden(callElement, selector, isHidden) {
    callElement.querySelectorAll(selector).forEach(function (element) {
        element.hidden = isHidden;
    });
}

// Naam, telefoon, aankomstuur en kaart van de pechverhelper
function showHelper(followedCall, call) {
    const callElement = followedCall.element;
    const helper = call.helper;

    callElement.querySelectorAll('.js-helper-name').forEach(function (name) {
        name.textContent = helper.firstName;
    });
    callElement.querySelector('.js-helper-call').setAttribute('href', 'tel:' + helper.phone);

    if (helper.arrivalTime !== null) {
        callElement.querySelector('.js-arrival').textContent = helper.arrivalTime;
    } else {
        callElement.querySelector('.js-arrival').textContent = 'volgt';
    }

    // De kaart pas maken als het blok zichtbaar is: Leaflet heeft de grootte van het vak nodig
    const mapElement = callElement.querySelector('.js-call-map');
    if (followedCall.map === null) {
        followedCall.map = showMap(mapElement, call.customerLat, call.customerLng);
    }
    mapElement.setAttribute('aria-label', 'Kaart met jouw locatie en die van ' + helper.firstName);

    // Geen locatie van de pechverhelper: alleen jouw speld
    if (helper.lat === null || helper.lng === null) {
        return;
    }

    // Alleen iets doen als de pechverhelper verplaatst is, anders springt de kaart elke 5 seconden terug
    if (helper.lat === followedCall.helperLat && helper.lng === followedCall.helperLng) {
        return;
    }

    if (followedCall.helperPin === null) {
        followedCall.helperPin = addPin(followedCall.map, helper.lat, helper.lng);
    } else {
        followedCall.helperPin.setLatLng([helper.lat, helper.lng]);
    }
    followedCall.helperLat = helper.lat;
    followedCall.helperLng = helper.lng;

    // Inzoomen zodat jij en de pechverhelper allebei op de kaart staan
    followedCall.map.fitBounds([
        [call.customerLat, call.customerLng],
        [helper.lat, helper.lng]
    ], { padding: [40, 40] });
}
