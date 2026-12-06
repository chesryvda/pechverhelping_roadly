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
        <div class="pechverhelper-inbox">
            <section class="pechverhelper-inbox__aside">
                <div class="pechverhelper-beschikbaarheid">
                    <div class="pechverhelper-beschikbaarheid__text">
                        <label class="pechverhelper-beschikbaarheid__label" for="availability">Beschikbaar</label>
                        <p class="pechverhelper-beschikbaarheid__help" id="availability-help">Je krijgt oproepen uit regio 9000 en omgeving.</p>
                    </div>
                    <input class="switch" id="availability" name="availability" type="checkbox" role="switch" checked aria-describedby="availability-help">
                </div>
            </section>

            <section class="pechverhelper-inbox__content">
                <h1>Open oproepen</h1>
                <p class="pechverhelper-inbox__intro">3 in je regio. De lijst ververst vanzelf. Voertuiggegevens zie je na het accepteren.</p>

                <ul class="pechverhelper-inbox__list">
                    <li>
                        <article class="pechverhelper-oproepkaart">
                            <div class="pechverhelper-oproepkaart__header">
                                <span class="badge badge--waiting">Wachten op hulp</span>
                                <time class="pechverhelper-oproepkaart__time" datetime="PT12M">12 min</time>
                            </div>
                            <h2 class="pechverhelper-oproepkaart__title">Batterij leeg</h2>
                            <p class="pechverhelper-oproepkaart__location">E17 richting Antwerpen, km 52,3 · 9052 Zwijnaarde</p>
                            <p class="pechverhelper-oproepkaart__description">Start niet meer na tankbeurt.</p>
                            <button class="button button--primary pechverhelper-oproepkaart__button" type="button">Accepteren</button>
                        </article>
                    </li>
                    <li>
                        <article class="pechverhelper-oproepkaart">
                            <div class="pechverhelper-oproepkaart__header">
                                <span class="badge badge--waiting">Wachten op hulp</span>
                                <time class="pechverhelper-oproepkaart__time" datetime="PT4M">4 min</time>
                            </div>
                            <h2 class="pechverhelper-oproepkaart__title">Lekke band</h2>
                            <p class="pechverhelper-oproepkaart__location">R4 richting Merelbeke · 9050 Gentbrugge</p>
                            <p class="pechverhelper-oproepkaart__description">Band rechts achter plat. Reservewiel aanwezig.</p>
                            <button class="button button--primary pechverhelper-oproepkaart__button" type="button">Accepteren</button>
                        </article>
                    </li>
                    <li>
                        <article class="pechverhelper-oproepkaart">
                            <div class="pechverhelper-oproepkaart__header">
                                <span class="badge badge--waiting">Wachten op hulp</span>
                                <time class="pechverhelper-oproepkaart__time" datetime="PT1M">1 min</time>
                            </div>
                            <h2 class="pechverhelper-oproepkaart__title">Sleutels in de auto</h2>
                            <p class="pechverhelper-oproepkaart__location">Kerkstraat 40 · 9000 Gent</p>
                            <p class="pechverhelper-oproepkaart__description">Auto op slot, sleutels liggen op de zetel.</p>
                            <button class="button button--primary pechverhelper-oproepkaart__button" type="button">Accepteren</button>
                        </article>
                    </li>
                </ul>
            </section>
        </div>
    </main>
</body>
</html>
