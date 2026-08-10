<?php
include_once 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header('Location: login.html');
    exit();
}

$stmtUser = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmtUser->execute([$_SESSION['user']]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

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
        <div style="max-width: 600px; margin: 1.5rem auto;">
            <h1>Crea un Nuovo Evento</h1>
            <p style="color: #666; margin-bottom: 1.5rem;">Compila i dettagli dell'evento per pubblicarlo sulla piattaforma.</p>

            <div class="event-section">
                <form action="new_event.php" method="POST">
                    <div style="margin-bottom: 1.25rem;">
                        <label style="display: block; font-weight: 600; margin-bottom: 0.4rem;">Nome Evento:</label>
                        <input type="text" name="name" placeholder="Es. Concerto in piazza" required style="width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 6px; font-size: 0.95rem; box-sizing: border-box;">
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="display: block; font-weight: 600; margin-bottom: 0.4rem;">Città:</label>
                        <input type="text" name="city" placeholder="Es. Torino" required style="width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 6px; font-size: 0.95rem; box-sizing: border-box;">
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="display: block; font-weight: 600; margin-bottom: 0.4rem;">Data Evento:</label>
                        <input type="date" name="date" required style="width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 6px; font-size: 0.95rem; box-sizing: border-box;">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; font-weight: 600; margin-bottom: 0.4rem;">Richiede Trasferimento in Auto?:</label>
                        <select name="car_needed" id="event_type" style="width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 6px; font-size: 0.95rem; box-sizing: border-box;">
                            <option value="false">No (Evento semplice)</option>
                            <option value="true">Sì (Organizzazione macchine / passaggi)</option>
                        </select>
                    </div>

                    <button type="submit" class="event-button button primary" style="font-weight: 600; margin-bottom: 0;">
                        Pubblica Evento
                    </button>
                </form>

                <?php if (isset($error)): ?>
                    <p style="color: red; margin-top: 1rem; font-weight: 500;"><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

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
