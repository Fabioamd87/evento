<?php
include_once 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header('Location: login.html');
    exit();
}

$user = $_SESSION['user'];

if (!$user || !$user['event_organizer']) {
    header('Location: events.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EvenTO - Crea Nuovo Evento</title>

    <link href="https://fonts.googleapis.com/css?family=Montserrat:100,100italic,200,200italic,300,300italic,regular,italic,500,500italic,600,600italic,700,700italic,800,800italic,900,900italic" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/meyer-reset/2.0/reset.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="main.css">
    <link rel="stylesheet" href="events.css">
    <link rel="stylesheet" href="css/nominatium.css">
</head>

<body>
    <header>
        <div class="container">
            <div class="logo">
                EvenTO
            </div>

            <input class="hamburger-button" type="checkbox" id="hamburger-button" />
            <label for="hamburger-button">
                <div></div>
            </label>

            <div class="menu">
                <?php include("menu.php"); ?>
            </div>
        </div>
    </header>

    <div class="page-content">
        <main class="event-page">
            <div class="event-header">
                <h1>Crea un Nuovo Evento</h1>
                <p class="event-subtitle">Compila i dettagli dell'evento per pubblicarlo sulla piattaforma.</p>
            </div>

            <div class="event-form-container">
                <section class="event-section">
                    <form action="new_event.php" method="POST">
                        <div class="new_event_element">
                            <label>Nome Evento:</label>
                            <input type="text" name="name" placeholder="Es. Concerto in piazza">
                        </div>
                        <div class="new_event_element">
                            <label>Descrizione:</label>
                            <textarea id="w3review" name="description" placeholder="Es. Picnic al parco"></textarea>
                        </div>

                        <div class="new_event_element">
                            <label>Luogo:</label>
                            <input id="search" type="text" name="place" placeholder="Es. Parco del Valentino">
                        </div>

                        <div id="results" class="new_event_element"></div>
                        <div id="error" class="new_event_element"></div>

                        <div class="new_event_element">
                            <label>Data Inizio Evento:</label>
                            <input type="datetime-local" name="start_datetime">
                        </div>

                        <div class="new_event_element">
                            <label>Data Fine Evento:</label>
                            <input type="datetime-local" name="end_datetime">
                        </div>

                        <div class="new_event_element">
                            <label>Richiede Trasferimento in Auto?:</label>
                            <select name="car_needed" id="event_type">
                                <option value="false">No (Evento semplice)</option>
                                <option value="true">Sì (Organizzazione macchine / passaggi)</option>
                            </select>
                        </div>

                        <input type="hidden" name="venue_name" id="venue_name">
                        <input type="hidden" name="address" id="address">
                        <input type="hidden" name="city" id="city">
                        <input type="hidden" name="postal_code" id="postal_code">
                        <input type="hidden" name="latitude" id="latitude">
                        <input type="hidden" name="longitude" id="longitude">

                        <button type="submit" class="event-button button primary">
                            Pubblica Evento
                        </button>
                    </form>

                    <?php if (isset($error)): ?>
                        <p class="error-message"><?= htmlspecialchars($error) ?></p>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>

    <script>

    const search = document.getElementById("search");
    const results = document.getElementById("results");
    const error = document.getElementById("error");

    let timeout = null;

    search.addEventListener("input", function () {

        clearTimeout(timeout);

        const query = this.value.trim();

        results.innerHTML = "";
        error.textContent = "";

        if (query.length < 3) {
            return;
        }

        timeout = setTimeout(() => {
            searchNominatim(query);
        }, 500);

    });


    async function searchNominatim(query) {

        const params = new URLSearchParams({
            q: query,
            format: "json",
            addressdetails: "1",
            limit: "5",
            countrycodes: "it"
        });

        const url =
            "https://nominatim.openstreetmap.org/search?" +
            params.toString();

        console.log("Richiesta:", url);

        try {

            const response = await fetch(url, {
                headers: {
                    "Accept": "application/json"
                }
            });

            if (!response.ok) {
                throw new Error(
                    "HTTP " + response.status
                );
            }

            const data = await response.json();

            console.log("Risultati:", data);

            results.innerHTML = "";

            if (data.length === 0) {
                results.innerHTML =
                    "<div class='result'>Nessun risultato</div>";
                return;
            }

            data.forEach(place => {

                const div = document.createElement("div");

                div.className = "result";

                div.textContent = place.display_name;

                div.addEventListener("click", function () {

                    search.value = place.display_name;

                    document.getElementById("venue_name").value =
                        place.address.amenity || "";

                    document.getElementById("address").value =
                        [
                            place.address.road,
                            place.address.house_number
                        ].filter(Boolean).join(", ");

                    document.getElementById("city").value =
                        place.address.city ||
                        place.address.town ||
                        place.address.village ||
                        "";

                    document.getElementById("postal_code").value =
                        place.address.postcode || "";

                    document.getElementById("latitude").value =
                        place.lat;

                    document.getElementById("longitude").value =
                        place.lon;

                    results.innerHTML = "";

                    console.log("Luogo selezionato:", place);
                });

                results.appendChild(div);
            });

        } catch (err) {

            console.error(err);

            error.textContent =
                "Errore nella ricerca: " + err.message;
        }
    }

    </script>

    <footer>
        Footer
    </footer>

    <script>
        const hamburgerButton = document.getElementById('hamburger-button');
        const headerLinks = document.querySelectorAll('header .container .menu a');

        headerLinks.forEach((link) => {
            link.addEventListener('click', () => hamburgerButton.checked = false);
        });
    </script>
</body>

</html>
