// Toont een nieuw voorstel in de inbox zonder de pagina te herladen (PRD P3).
// Elke 5 seconden vraagt het script aan voorstel-ophalen.php hoe de inbox eruitziet,
// en elke seconde telt de timer af hoeveel van de 60 seconden er nog over zijn.
// inbox.php laadt dit script alleen als je beschikbaar bent en geen lopende oproep hebt.
// Let op: locatie.js draait op dezelfde pagina, dus de namen hieronder zijn anders dan daar.

const secondsBetweenChecks = 5;

// Hetzelfde CSRF-token als locatie.js, uit het verborgen veld in inbox.php
const offerCsrfToken = document.querySelector('#csrf-token').value;

// Hoeveel seconden het voorstel nog loopt. De server zet dit elke 5 seconden juist.
let secondsLeft = 0;

// Toont of verbergt een blok met het attribuut hidden
function showElement(selector, isVisible) {
    document.querySelector(selector).hidden = !isVisible;
}

// Toont de resterende seconden. Op 0 verdwijnen de knoppen: het voorstel is verlopen.
function showTimer() {
    const isExpired = secondsLeft <= 0;

    if (isExpired) {
        document.querySelector('#offer-seconds').textContent = 0;
    } else {
        document.querySelector('#offer-seconds').textContent = secondsLeft;
    }

    showElement('#offer-actions', !isExpired);
    showElement('#offer-expired', isExpired);
}

// Telt elke seconde één seconde af
function countDown() {
    if (secondsLeft > 0) {
        secondsLeft = secondsLeft - 1;
        showTimer();
    }
}

// Past de inbox aan met de gegevens van de server (zie Assignment::getInboxData())
function showInbox(inboxData) {
    // Een toestand die deze pagina niet zelf kan tonen (lopende oproep, pauze, uitgeklokt): één keer herladen
    if (inboxData.state !== 'voorstel' && inboxData.state !== 'geannuleerd' && inboxData.state !== 'geen-voorstel') {
        window.location.reload();
        return;
    }

    const hasOffer = inboxData.state === 'voorstel';

    showElement('#offer-block', hasOffer);
    showElement('#waiting-block', !hasOffer);
    showElement('#cancelled-info', inboxData.state === 'geannuleerd');

    // Met een open voorstel geen pauze of uitklokken (de server controleert dit ook)
    document.querySelector('#pause-button').disabled = hasOffer;
    document.querySelector('#clock-out-button').disabled = hasOffer;
    showElement('#shift-locked-info', hasOffer);

    if (hasOffer) {
        // textContent toont alles als gewone tekst, nooit als HTML: zo kan er geen script in sluipen (XSS)
        document.querySelector('#offer-title').textContent = inboxData.title;
        document.querySelector('#offer-distance').textContent = inboxData.distance;
        document.querySelector('#offer-vehicle-type').textContent = inboxData.vehicleType;
        document.querySelector('#offer-place').textContent = inboxData.place;
        document.querySelector('#offer-id').value = inboxData.offerId;
        document.querySelector('#refusals-this-week').textContent = inboxData.refusalsThisWeek;

        // Na 3 weigeringen deze week verdwijnt de knop Weigeren (de server weigert het ook)
        showElement('#refuse-button', inboxData.canRefuse);
        showElement('#max-refusals-info', !inboxData.canRefuse);

        secondsLeft = inboxData.secondsLeft;
        showTimer();
    }
}

// Vraagt de server of er een voorstel is. De server start daarbij ook de toewijzing (Assignment::checkAll()).
function checkOffer() {
    const formData = new FormData();
    formData.append('csrf_token', offerCsrfToken);

    fetch('voorstel-ophalen.php', { method: 'POST', body: formData })
        .then(function (response) {
            if (!response.ok) {
                response.text().then(function (message) {
                    console.warn('Voorstel niet opgehaald: ' + message);
                });
                return;
            }
            // response.json() zet de JSON-tekst van de server om naar een JavaScript-object
            response.json().then(showInbox);
        })
        .catch(function () {
            console.warn('Voorstel niet opgehaald: geen verbinding met de server.');
        });
}

checkOffer();
setInterval(checkOffer, secondsBetweenChecks * 1000);
setInterval(countDown, 1000);
