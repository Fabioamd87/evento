<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EvenTO - Partecipazione Evento</title>

    <link
        href="https://fonts.googleapis.com/css?family=Montserrat:100,100italic,200,200italic,300,300italic,regular,italic,500,500italic,600,600italic,700,700italic,800,800italic,900,900italic"
        rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/meyer-reset/2.0/reset.min.css"
        integrity="sha256-gvEnj2axkqIj4wbYhPjbWV7zttgpzBVEgHub9AAZQD4=" crossorigin="anonymous" />
    <link rel="stylesheet" href="main.css">
    <link rel="stylesheet" href="events.css">
    <link rel="stylesheet" href="car.css">
</head>

<body>
    <?php
    include 'db.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user'])) {
        header('Location: index.php');
        exit();
    }

    $event_id = $_GET['id'] ?? ($_SESSION['event_id'] ?? null);

    if (!$event_id) {
        header('Location: events.php');
        exit();
    }

    $_SESSION['event_id'] = $event_id;

    // Fetch user info
    $stmtUser = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmtUser->execute([$_SESSION['user']]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        header('Location: index.php');
        exit();
    }

    // Fetch event info
    $stmtEvent = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmtEvent->execute([$event_id]);
    $event = $stmtEvent->fetch(PDO::FETCH_ASSOC);

    if (!$event) {
        header('Location: events.php');
        exit();
    }

    // Check if user is already participating
    $stmtPart = $pdo->prepare("SELECT * FROM partecipations WHERE user_id = ? AND event_id = ?");
    $stmtPart->execute([$user['id'], $event_id]);
    $alreadyPart = $stmtPart->fetch(PDO::FETCH_ASSOC);

    if ($alreadyPart) {
        header('Location: event.php?id=' . $event_id);
        exit();
    }
    ?>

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
            <header class="event-header">
                <h1><?= htmlspecialchars($event['name']) ?></h1>
                <p class="event-subtitle">📍 <?= htmlspecialchars($event['city']) ?> • 📅 <?= date('d/m/Y', strtotime($event['date'])) ?></p>
            </header>

            <div class="car-options-container">
                <section class="event-section">
                    <h2>Opzioni di Partecipazione</h2>
                    <p class="car-options-subtitle">Questo evento richiede la gestione delle macchine. Indica come desideri partecipare:</p>

                    <form action="eventactions.php" method="POST">
                        <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                        <input type="hidden" name="action" value="join">

                        <label class="option-card selected" id="card_need_ride" onclick="selectOption('need_ride')">
                            <input type="radio" name="car_option" value="need_ride" id="radio_need_ride" checked>
                            <div>
                                <div class="option-title">🙋‍♂️ Ho bisogno di un passaggio</div>
                                <div class="option-desc">Verrai assegnato a un'auto con posti liberi o messo in lista d'attesa.</div>
                            </div>
                        </label>

                        <label class="option-card" id="card_offer_car" onclick="selectOption('offer_car')">
                            <input type="radio" name="car_option" value="offer_car" id="radio_offer_car">
                            <div>
                                <div class="option-title">🚗 Offro un passaggio (Vengo in auto)</div>
                                <div class="option-desc">Metti a disposizione la tua auto e definisci i posti liberi per gli altri partecipanti.</div>

                                <div class="seats-box" id="seats_box" onclick="event.stopPropagation();">
                                    <label for="seats">Posti auto liberi disponibili:</label>
                                    <input type="number" id="seats" name="seats" min="1" max="8" value="3">
                                </div>
                            </div>
                        </label>

                        <div class="actions-group">
                            <button type="submit" class="btn-confirm">Conferma Partecipazione</button>
                            <a href="event.php?id=<?= (int)$event['id'] ?>" class="btn-cancel">Annulla</a>
                        </div>
                    </form>
                </section>
            </div>
        </main>
    </div>

    <footer>
        Footer
    </footer>

    <script>
        const hamburgerButton = document.getElementById('hamburger-button');
        const headerLinks = document.querySelectorAll('header .container .menu a');

        headerLinks.forEach((link) => {
            link.addEventListener('click', (e) => hamburgerButton.checked = false);
        });

        function selectOption(option) {
            const cardNeedRide = document.getElementById('card_need_ride');
            const cardOfferCar = document.getElementById('card_offer_car');
            const radioNeedRide = document.getElementById('radio_need_ride');
            const radioOfferCar = document.getElementById('radio_offer_car');
            const seatsBox = document.getElementById('seats_box');

            if (option === 'need_ride') {
                radioNeedRide.checked = true;
                cardNeedRide.classList.add('selected');
                cardOfferCar.classList.remove('selected');
                seatsBox.style.display = 'none';
            } else if (option === 'offer_car') {
                radioOfferCar.checked = true;
                cardOfferCar.classList.add('selected');
                cardNeedRide.classList.remove('selected');
                seatsBox.style.display = 'block';
            }
        }
    </script>
</body>

</html>