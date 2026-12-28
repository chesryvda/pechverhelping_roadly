// Zet tijdens het typen vanzelf / in de geboortedatum, spaties in het telefoonnummer (issue #65)
// en streepjes in de nummerplaat (issue #71). Een pagina hoeft niet al deze velden te hebben.
// Dit helpt alleen bij het invullen. De echte controle gebeurt in PHP, in de setters van Customer.

// "13071999" wordt "13/07/1999"
function formatBirthDate(text) {
    // Vult de browser de datum zelf in, dan is het soms "1999-07-13": draai de volgorde om
    if (/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/.test(text)) {
        text = text.split('-').reverse().join('/');
    }

    // "5/9/1990" wordt "05/09/1990": zet een 0 voor een dag of maand van één cijfer
    text = text.replace(/[-. ]/g, '/').replace(/\b([0-9])\//g, '0$1/');

    // Hou alleen de cijfers over en zet de / er opnieuw tussen
    const digits = text.replace(/[^0-9]/g, '');
    return joinParts([digits.slice(0, 2), digits.slice(2, 4), digits.slice(4)], '/');
}

// "0478123456" wordt "0478 12 34 56", en "+32478123456" wordt "+32 478 12 34 56"
function formatPhone(text) {
    const phone = text.replace(/[^0-9+]/g, '');

    if (phone.startsWith('+32')) {
        // Verdeel het nummer alsof het met 0 begint, en haal die 0 daarna weer weg
        const number = formatBelgianNumber('0' + phone.slice(3));
        return joinParts(['+32', number.slice(1)], ' ');
    }

    // Een nummer uit een ander land heeft een andere verdeling: laat het zoals de klant het typt
    if (phone.startsWith('+') || phone.startsWith('00')) {
        return text;
    }

    return formatBelgianNumber(phone);
}

// Hoeveel cijfers er in het eerste en tweede stuk staan, hangt af van het soort nummer
function formatBelgianNumber(digits) {
    let first = 3;
    let second = 2;

    if (/^04[5-9]/.test(digits)) {
        // Gsm: 0478 12 34 56
        first = 4;
    } else if (/^0[2349]/.test(digits)) {
        // Vast nummer met een korte zone: 02 123 45 67
        first = 2;
        second = 3;
    }

    const rest = digits.slice(first + second);
    return joinParts([digits.slice(0, first), digits.slice(first, first + second), rest.slice(0, 2), rest.slice(2)], ' ');
}

// "1abc234" wordt "1-ABC-234"
function formatLicensePlate(text) {
    const plate = text.toUpperCase().replace(/[^0-9A-Z]/g, '');

    // Een Belgische plaat begint met een cijfer. Anders geen streepjes: PHP geeft dan de melding.
    if (!/^[0-9]/.test(plate)) {
        return plate;
    }
    return joinParts([plate.slice(0, 1), plate.slice(1, 4), plate.slice(4)], '-');
}

// Plakt de stukken aan elkaar. Lege stukken vallen weg, zodat er geen teken op het einde blijft staan.
function joinParts(parts, separator) {
    return parts.filter(function (part) {
        return part !== '';
    }).join(separator);
}

// Koppelt een veld aan zijn functie
function formatWhileTyping(input, format) {
    // Staat dit veld niet op de pagina, dan is er niets te doen
    if (input === null) {
        return;
    }

    input.addEventListener('input', function () {
        // selectionStart is de plaats van de cursor. Verbetert de klant iets in het midden, dan wachten we:
        // een nieuwe waarde zet de cursor anders telkens op het einde.
        if (input.selectionStart === input.value.length) {
            input.value = format(input.value);
        }
    });

    // Bij het verlaten van het veld
    input.addEventListener('change', function () {
        input.value = format(input.value);
    });

    // Staat er al iets in (na een fout of na "Terug"), maak dat dan ook leesbaar
    input.value = format(input.value);
}

formatWhileTyping(document.querySelector('#birth-date'), formatBirthDate);
formatWhileTyping(document.querySelector('#phone'), formatPhone);
formatWhileTyping(document.querySelector('#license-plate'), formatLicensePlate);
