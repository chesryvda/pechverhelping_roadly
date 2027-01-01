// Vernieuwt "Nu actief" op het admindashboard en de status op admin/pechverhelpers.php zonder herladen (#96).
// Elke 10 seconden vraagt het script aan nu-actief.php welke oproepen lopen en hoe het met de pechverhelpers staat.
// Alles komt op de pagina met textContent, nooit als HTML (geen XSS).

const secondsBetweenRefreshes = 10;

// Vraagt de gegevens aan de server
function refreshActive() {
    // Staat een dialoog open (Toewijzen of Deactiveren), dan wachten we: de pagina verandert niet onder de admin
    if (document.querySelector('dialog[open]')) {
        return;
    }

    fetch('nu-actief.php')
        .then(function (response) {
            // Code 401 (niet meer aangemeld), 500 of een andere fout: naar catch hieronder
            if (!response.ok) {
                throw new Error('De lijst kon niet worden opgehaald.');
            }
            // response.json() zet de JSON-tekst van de server om naar een JavaScript-object
            return response.json();
        })
        .then(function (data) {
            showActiveCalls(data.calls);
            showHelperStatuses(data.helpers);
            document.querySelector('#last-update').textContent = data.updatedAt;
            document.querySelector('#refresh-error').hidden = true;
        })
        .catch(function () {
            // Geen verbinding of een fout op de server: we proberen het over 10 seconden opnieuw
            document.querySelector('#refresh-error').hidden = false;
        });
}

// Dashboard: bouwt de lijst "Nu actief" opnieuw op met de lege rij uit <template id="active-call-template">
function showActiveCalls(calls) {
    const list = document.querySelector('#active-calls');
    if (!list) {
        return;
    }
    const template = document.querySelector('#active-call-template');

    list.replaceChildren();
    calls.forEach(function (call) {
        const item = template.content.firstElementChild.cloneNode(true);
        item.querySelector('.js-call-title').textContent = call.customer + ' · ' + call.licensePlate;
        item.querySelector('.js-call-details').textContent = call.location + ' · pechverhelper: ' + call.helper;

        const badge = item.querySelector('.js-call-badge');
        badge.textContent = call.status;
        badge.classList.add('badge--' + call.badge);

        // De knop Toewijzen alleen bij een oproep die nog wacht. De link houdt de periode vast (data-assign-page).
        const assignLink = item.querySelector('.js-call-assign');
        if (call.canAssign) {
            assignLink.href = list.dataset.assignPage + '&toewijzen=' + encodeURIComponent(call.callId);
        } else {
            assignLink.remove();
        }

        list.appendChild(item);
    });

    document.querySelector('#no-active-calls').hidden = calls.length > 0;
}

// Lijst van de pechverhelpers: past per rij (data-helper-id) de badge van de status aan
function showHelperStatuses(helpers) {
    document.querySelectorAll('[data-helper-id]').forEach(function (row) {
        const helper = helpers.find(function (item) {
            return String(item.helperId) === row.dataset.helperId;
        });
        if (helper === undefined) {
            return;
        }

        const badge = row.querySelector('.js-helper-status');
        badge.textContent = helper.status;
        badge.className = 'badge badge--' + helper.badge + ' js-helper-status';
    });
}

setInterval(refreshActive, secondsBetweenRefreshes * 1000);
