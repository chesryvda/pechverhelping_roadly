<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testing - Klant dashboard</title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/klant/klant-dashboard.css">
    <!-- Tijdelijk: alleen voor de testpagina -->
    <style>
        .dashboard-example {
            display: flex;
            flex-direction: column;
            gap: var(--space-4);
            margin-bottom: var(--space-16);
        }
    </style>
</head>
<body>
    <main class="wrapper">
        <!-- K04 Geen oproep -->
        <section class="dashboard-example" aria-labelledby="k04-title">
            <h2 id="k04-title">K04 Geen oproep</h2>
            <div class="klant-dashboard">
                <div class="klant-dashboard__main">
                    <h1>Dag Sofie</h1>

                    <div class="klant-dashboard__counters">
                        <div class="counter-tile klant-dashboard__counter">
                            <p class="counter-tile__value">2/3</p>
                            <p class="counter-tile__label">oproepen over in deze periode</p>
                        </div>
                        <div class="counter-tile klant-dashboard__counter">
                            <p class="counter-tile__value">102</p>
                            <p class="counter-tile__label">dagen tot verlenging</p>
                        </div>
                    </div>

                    <a class="emergency-button" href="#" aria-describedby="k04-emergency-note">
                        <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                        Pech melden
                    </a>
                    <p class="note note--primary" id="k04-emergency-note">Daarna vragen we waar je staat en wat er gebeurd is.</p>
                </div>

                <div class="klant-dashboard__aside">
                    <section class="klant-dashboard__section" aria-labelledby="k04-subscription-title">
                        <h2 id="k04-subscription-title">Je abonnement</h2>
                        <div class="card">
                            <div class="card__header">
                                <h3 class="card__title">Roadly Basis</h3>
                                <span class="status-badge status-badge--positive">Betaald</span>
                            </div>
                            <p class="card__text">14/03/2026 tot 13/03/2027. Verlengt automatisch.</p>
                        </div>
                    </section>

                    <section class="klant-dashboard__section" aria-labelledby="k04-last-call-title">
                        <h2 id="k04-last-call-title">Laatste oproep</h2>
                        <div class="card">
                            <div class="card__header">
                                <h3 class="card__title">12/04/2026 · Lekke band</h3>
                                <span class="status-badge status-badge--positive">Opgelost</span>
                            </div>
                            <p class="card__text">E40 richting Gent, 9070 Destelbergen</p>
                        </div>
                    </section>
                </div>
            </div>
        </section>
        <!-- K07 Wachten op hulp -->
        <section class="dashboard-example" aria-labelledby="k07-title">
            <h2 id="k07-title">K07 Wachten op hulp</h2>
            <div class="klant-dashboard">
                <div class="klant-dashboard__main klant-status">
                    <p class="klant-status__badge" aria-live="polite">
                        <span class="status-badge status-badge--waiting">Wachten op hulp</span>
                    </p>
                    <div class="klant-dashboard__counters">
                        <div class="counter-tile klant-dashboard__counter">
                            <p class="counter-tile__value">3 min</p>
                            <p class="counter-tile__label">sinds je oproep</p>
                        </div>
                        <div class="counter-tile klant-dashboard__counter">
                            <p class="counter-tile__value">14:32</p>
                            <p class="counter-tile__label">gemeld om</p>
                        </div>
                    </div>
                    <p class="klant-status__text">We zoeken een verhelper in je buurt. Je krijgt een sms zodra iemand je oproep aanneemt. Blijf achter de vangrail met je fluohesje aan.</p>
                    <button class="button button--danger klant-status__button" type="button" aria-describedby="k07-cancel-note">Oproep annuleren</button>
                    <p class="note note--primary" id="k07-cancel-note">Kan zolang niemand je oproep heeft aangenomen. Een geannuleerde oproep telt niet mee.</p>
                    <a class="emergency-button" role="link" aria-disabled="true" aria-describedby="k07-emergency-note">
                        <img class="emergency-button__icon" src="../assets/icons/alert-triangle-disabled.svg" alt="" width="24" height="24">
                        Pech melden
                    </a>
                    <p class="note note--primary" id="k07-emergency-note">1 oproep tegelijk. Die van 14:32 loopt nog.</p>
                </div>
                <div class="klant-dashboard__aside klant-dashboard__aside--desktop">
                    <section class="klant-dashboard__panel" aria-labelledby="k07-safety-title">
                        <h2 id="k07-safety-title">Veilig wachten</h2>
                        <ul class="klant-dashboard__panel-list">
                            <li>Zet je fluohesje aan voor je uitstapt.</li>
                            <li>Wacht achter de vangrail, niet in je auto.</li>
                            <li>Plaats je gevarendriehoek 30 m achter je auto. Op de snelweg 100 m.</li>
                            <li>In gevaar? Bel 112.</li>
                        </ul>
                    </section>
                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Je abonnement Roadly Basis verlengt op 14/03/2027.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- K08 Geaccepteerd of onderweg -->
        <section class="dashboard-example" aria-labelledby="k08-title">
            <h2 id="k08-title">K08 Geaccepteerd of onderweg</h2>
            <div class="klant-dashboard">
                <div class="klant-dashboard__main klant-status">
                    <p class="klant-status__badge" aria-live="polite">
                        <span class="status-badge status-badge--on-the-way">Onderweg</span>
                    </p>
                    <div class="klant-dashboard__counters">
                        <div class="counter-tile klant-dashboard__counter">
                            <p class="counter-tile__value">12</p>
                            <p class="counter-tile__label">min sinds je oproep</p>
                        </div>
                        <div class="counter-tile klant-dashboard__counter">
                            <p class="counter-tile__value">± 14:55</p>
                            <p class="counter-tile__label">verwachte aankomst</p>
                        </div>
                    </div>
                    <p class="klant-status__text">Kevin nam je oproep om 14:41 aan en is onderweg. Hij belt je als hij in de buurt is. E17 richting Antwerpen, km 52,3.</p>
                    <a class="button button--secondary klant-status__button" href="#">Bel Kevin</a>
                    <button class="button klant-status__button" type="button" disabled aria-describedby="k08-cancel-note">Oproep annuleren</button>
                    <p class="note note--primary" id="k08-cancel-note">Annuleren kan niet meer: Kevin heeft je oproep aangenomen.</p>
                    <a class="emergency-button" role="link" aria-disabled="true" aria-describedby="k08-emergency-note">
                        <img class="emergency-button__icon" src="../assets/icons/alert-triangle-disabled.svg" alt="" width="24" height="24">
                        Pech melden
                    </a>
                    <p class="note note--primary" id="k08-emergency-note">1 oproep tegelijk. Die van 14:32 loopt nog.</p>
                </div>
                <div class="klant-dashboard__aside klant-dashboard__aside--desktop">
                    <section class="klant-dashboard__panel" aria-labelledby="k08-safety-title">
                        <h2 id="k08-safety-title">Veilig wachten</h2>
                        <ul class="klant-dashboard__panel-list">
                            <li>Zet je fluohesje aan voor je uitstapt.</li>
                            <li>Wacht achter de vangrail, niet in je auto.</li>
                            <li>Plaats je gevarendriehoek 30 m achter je auto. Op de snelweg 100 m.</li>
                            <li>In gevaar? Bel 112.</li>
                        </ul>
                    </section>
                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Je abonnement Roadly Basis verlengt op 14/03/2027.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- K09 Opgelost -->
        <section class="dashboard-example" aria-labelledby="k09-title">
            <h2 id="k09-title">K09 Opgelost</h2>
            <div class="klant-dashboard">
                <div class="klant-dashboard__main klant-status">
                    <p class="klant-status__badge" aria-live="polite">
                        <span class="status-badge status-badge--positive">Opgelost</span>
                    </p>
                    <h1>Je kunt weer verder</h1>
                    <p class="klant-status__text">Kevin heeft je batterij opgeladen om 15:05. Deze oproep telt als 2 van 3 in deze periode.</p>
                    <h2 class="klant-status__subtitle">Wat nu?</h2>
                    <p class="klant-status__text">Is er toch nog een probleem? Meld dan opnieuw pech of bel Roadly.</p>
                    <div class="klant-dashboard__counters">
                        <div class="counter-tile klant-dashboard__counter">
                            <p class="counter-tile__value">1/3</p>
                            <p class="counter-tile__label">oproepen over in deze periode</p>
                        </div>
                        <div class="counter-tile klant-dashboard__counter">
                            <p class="counter-tile__value">33 min</p>
                            <p class="counter-tile__label">van oproep tot oplossing</p>
                        </div>
                    </div>
                    <a class="emergency-button" href="#">
                        <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                        Pech melden
                    </a>
                </div>
                <div class="klant-dashboard__aside klant-dashboard__aside--desktop">
                    <section class="klant-dashboard__panel" aria-labelledby="k09-safety-title">
                        <h2 id="k09-safety-title">Veilig wachten</h2>
                        <ul class="klant-dashboard__panel-list">
                            <li>Zet je fluohesje aan voor je uitstapt.</li>
                            <li>Wacht achter de vangrail, niet in je auto.</li>
                            <li>Plaats je gevarendriehoek 30 m achter je auto. Op de snelweg 100 m.</li>
                            <li>In gevaar? Bel 112.</li>
                        </ul>
                    </section>
                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Je abonnement Roadly Basis verlengt op 14/03/2027.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Pechknop -->
        <section class="dashboard-example" aria-labelledby="emergency-title">
            <h2 id="emergency-title">Pechknop</h2>
            <a class="emergency-button" href="#">
                <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                Pech melden
            </a>
            <a class="emergency-button" role="link" aria-disabled="true" aria-describedby="emergency-disabled-note">
                <img class="emergency-button__icon" src="../assets/icons/alert-triangle-disabled.svg" alt="" width="24" height="24">
                Pech melden
            </a>
            <p class="note note--primary" id="emergency-disabled-note">1 oproep tegelijk. Die van 14:32 loopt nog.</p>
        </section>

        <!-- Statusbadge -->
        <section class="dashboard-example" aria-labelledby="badge-title">
            <h2 id="badge-title">Statusbadge</h2>
            <p>
                <span class="status-badge status-badge--waiting">Wachten op hulp</span>
                <span class="status-badge status-badge--on-the-way">Onderweg</span>
                <span class="status-badge status-badge--positive">Opgelost</span>
                <span class="status-badge status-badge--garage">Doorverwezen naar garage</span>
                <span class="status-badge status-badge--neutral">Geannuleerd</span>
                <span class="status-badge status-badge--negative">Te laat</span>
            </p>
        </section>
    </main>
</body>
</html>
