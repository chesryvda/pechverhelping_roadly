<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Inbox</title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/pechverhelper/pechverhelper.css">
    <link rel="stylesheet" href="../css/pechverhelper/pechverhelper-inbox.css">
</head>
<body>
    <main class="wrapper">
        <div class="pechverhelper-inbox pechverhelper-inbox--uit">
            <h1 class="visually-hidden">Inbox</h1>

            <section class="pechverhelper-inbox__aside">
                <div class="pechverhelper-beschikbaarheid pechverhelper-beschikbaarheid--uit">
                    <div class="pechverhelper-beschikbaarheid__text">
                        <label class="pechverhelper-beschikbaarheid__label" for="availability">Niet beschikbaar</label>
                        <p class="pechverhelper-beschikbaarheid__help" id="availability-help">Je krijgt geen oproepen.</p>
                    </div>
                    <input class="switch" id="availability" name="availability" type="checkbox" role="switch" aria-describedby="availability-help">
                </div>
            </section>

            <section class="pechverhelper-inbox__content">
                <div class="empty-state">
                    <h2 class="empty-state__title">Je inbox is verborgen</h2>
                    <p class="empty-state__text">Zet je beschikbaarheid aan om de open oproepen in je regio te zien.</p>
                    <button class="button button--primary pechverhelper-inbox__button" type="button">Beschikbaar worden</button>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
