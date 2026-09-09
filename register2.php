<?php
// Inclusione connessione database e avvio sessione
include_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Opzionale: decommenta le righe sottostanti se la pagina deve essere protetta da login
/*
if (!isset($_SESSION['user'])) {
    header('Location: login.html');
    exit();
}
*/
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EvenTO - Titolo Pagina</title>

    <!-- Google Font & Meyer Reset -->
    <link href="https://fonts.googleapis.com/css?family=Montserrat:100,100italic,200,200italic,300,300italic,regular,italic,500,500italic,600,600italic,700,700italic,800,800italic,900,900italic" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/meyer-reset/2.0/reset.min.css" integrity="sha256-gvEnj2axkqIj4wbYhPjbWV7zttgpzBVEgHub9AAZQD4=" crossorigin="anonymous" />
    
    <!-- CSS di base dell'applicazione -->
    <link rel="stylesheet" href="main.css">

    <!-- CSS personalizzato (opzionale per questa nuova pagina) -->
    <!-- <link rel="stylesheet" href="custom.css"> -->
</head>

<body>
    <!-- Intestazione (Header) con Menu Navigazione -->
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

    <!-- Contenuto Principale della Pagina -->
<main>
        <h1>Registrati</h1>

        <form action="register.php" method="POST">

            <div>
                <label for="email">Email*:</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                >
            </div>

            <div>
                <label for="password">Password*:</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                >
            </div>

            <div>
                <label for="name">Nome*:</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    required
                >
            </div>

            <div>
                <label for="city">Città*:</label>
                <input
                    type="text"
                    id="city"
                    name="city"
                    required
                >
            </div>

            <div>
                <label for="birth_date">Data di nascita:</label>
                <input
                    type="date"
                    id="birth_date"
                    name="birth_date"
                >
            </div>

            <button type="submit">Registrati</button>

        </form>
    </main>

    <!-- Piè di pagina (Footer) -->
    <footer>
        Footer
    </footer>

    <!-- Script gestione menu mobile responsive -->
    <script>
        const hamburgerButton = document.getElementById('hamburger-button');
        const headerLinks = document.querySelectorAll('header .container .menu a');

        headerLinks.forEach((link) => {
            link.addEventListener('click', () => hamburgerButton.checked = false);
        });
    </script>
</body>

</html>