<!DOCTYPE html>
<html lang="en">



<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EvenTO</title>
    <!-- si puo mettere il titolo della pagina con il nome dell evento -->

    <link
        href="https://fonts.googleapis.com/css?family=Montserrat:100,100italic,200,200italic,300,300italic,regular,italic,500,500italic,600,600italic,700,700italic,800,800italic,900,900italic"
        rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/meyer-reset/2.0/reset.min.css"
        integrity="sha256-gvEnj2axkqIj4wbYhPjbWV7zttgpzBVEgHub9AAZQD4=" crossorigin="anonymous" />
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

    <?php
    include 'db.php';
    if (!isset($_SESSION['user'])) {
        header('Location: index.php');
        exit();
    }
    ?>
    

    <div class="page-content">

    <main class="event-page">

    <?php
    $event_id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT events.*, users.name as organizer_name FROM events LEFT JOIN users ON events.organizer_id = users.id WHERE events.id = ?");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$event) {
        header('Location: events.php');
        exit();
    }

    $user = $_SESSION['user'];
    $is_organizer = ($user['id'] == $event['organizer_id']);
    $organizer_name = $event['organizer_name'] ?? 'Sconosciuto';
    ?>

    <div class="event-header">

        <h1>
            <?= htmlspecialchars($event['name']) ?>
        </h1>

        <p class="event-subtitle">
            Evento pubblico
        </p>

    </div>

    <section class="event-layout">
        <article class="event-content">
            <section class="event-section">

            <div class="event-info">
                <?php

                $stmt = $pdo->prepare(
                    "SELECT id,name,with_car,seats,car_id
                    FROM users
                    JOIN event_participants ON users.id = event_participants.user_id
                    WHERE event_participants.event_id = ?");
                $stmt->execute([$event['id']]);
                $participants = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $participants_ids = [];
                if ($participants){
                    foreach ($participants as $participant){
                        $participants_ids[] = $participant['id'];
                    }
                }
                ?>

                <div>📍 <?= htmlspecialchars($event['venue_name']) ?></div>
                <div>🗺️ <?= htmlspecialchars($event['address']) ?></div>
                <div>📅 <?= date('d/m/Y H:i', strtotime($event['start_datetime'])) ?></div>
                <div>👤 <?= htmlspecialchars($organizer_name) ?></div>

                <?php if (!empty($event['car_needed']) && ($event['car_needed'] === 'true' || $event['car_needed'] === true || $event['car_needed'] == '1')): ?>
                    <div>🚗 Auto necessaria</div>
                <?php endif; ?>
            </div></section>

        <section class="event-section event-description">
            <h2>Descrizione</h2>
            <p>
            <?= nl2br(
                htmlspecialchars($event['description'])
            )?>
            </p>
    </section>

    <?php
    $cars = [];
    $waiting = [];
    $participants_ids = [];

    if ($participants) {
        foreach ($participants as $participant) {
            //controllo se guidatore, nel caso creo struttura dati auto
            if ($participant['id'] == $participant['car_id']) {
                $cars[$participant['id']] = [
                    'driver' => $participant,
                    'passengers' => [],
                    'free_seats' => $participant['seats']
                ];
            }
        }

        foreach ($participants as $participant) {
            if (isset($cars[$participant['car_id']]) && $participant['id'] != $participant['car_id']) {
                $cars[$participant['car_id']]['passengers'][] = $participant;
                $cars[$participant['car_id']]['free_seats']--;
            }
        }

        foreach ($participants as $participant) {
            if (empty($participant['car_id'])) {
                $waiting[] = $participant;
            }
        }
    }
    ?>

    <section class="event-section">
        <?php if (!empty($event['car_needed']) && ($event['car_needed'] === 'true' || $event['car_needed'] === true || $event['car_needed'] == 1)): ?>
            <p>Lista Macchine:</p>

            <?php foreach ($cars as $car): ?>
                <div class="car-card">
                    <div class="driver" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <div>
                            🚗 <a href="user.php?id=<?= (int)$car['driver']['id'] ?>">
                                <?= htmlspecialchars($car['driver']['name']) ?>
                                <?php if ($car['driver']['id'] == $_SESSION['user']['id']) {echo '(Tu)';} ?>
                            </a>
                            <?php if (isset($user['id']) && $user['id'] == $car['driver']['id']): ?>
                                <small style="color: #36bae6; margin-left: 6px;">(Guidatore)</small>
                            <?php endif; ?>
                        </div>

                        <?php 
                        $is_my_current_car = false;
                        if (isset($user['id']) && isset($car['passengers'])) {
                            foreach ($car['passengers'] as $p) {
                                if ($p['id'] == $user['id']) {
                                    $is_my_current_car = true;
                                    break;
                                }
                            }
                        }
                        $is_driver = (isset($user['id']) && isset($cars[$user['id']]));
                        $is_participant = (isset($user['id']) && in_array($user['id'], $participants_ids));

                        ?>

                        <?php if ($is_my_current_car): ?>
                            <span class="meta" style="font-size: 0.85rem; color: #27ae60; font-weight: 600;">✓ La tua auto</span>
                        <?php elseif ($is_participant && !$is_driver && $car['free_seats'] > 0): ?>
                            <form action="eventactions.php" method="POST" style="margin: 0;">
                                <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                                <input type="hidden" name="car_id" value="<?= (int)$car['driver']['id'] ?>">
                                <button type="submit" name="action" value="change_car" class="button primary" style="padding: 0.25rem 0.6rem; font-size: 0.8rem; cursor: pointer;">
                                    Spostati qui 🚗
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <ul>
                        <?php foreach ($car['passengers'] as $passenger): ?>
                            <li>
                                <a href="user.php?id=<?= (int)$passenger['id'] ?>">
                                    <?= htmlspecialchars($passenger['name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>

                        <?php for ($i = 0; $i < $car['free_seats']; $i++): ?>
                            <li class="empty">Posto libero</li>
                        <?php endfor; ?>
                    </ul>
                </div>
            <?php endforeach; ?>

            <p>In attesa di un passaggio:</p>

            <?php if ($waiting): ?>
                <?php foreach ($waiting as $person): ?>
                    <div class="car-card">
                        <a href="user.php?id=<?= (int)$person['id'] ?>">
                            <?= htmlspecialchars($person['name']) ?>
                            <?php if (isset($user['id']) && $user['id'] == $person['id'])
                            echo ' (Tu)'; ?>
                        </a>

                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Nessuno in attesa.</p>
            <?php endif; ?>

        <?php else: ?>
            <!-- Caso eventi semplici (senza auto) -->
            <h2>Lista Partecipanti (<?= count($participants) ?>)</h2>
            <?php if (!empty($participants)): ?>
                <ul>
                    <?php foreach ($participants as $participant): ?>
                        <li>
                            👤 <a href="user.php?id=<?= (int)$participant['id'] ?>">
                                <?= htmlspecialchars($participant['name']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Nessun partecipante al momento.</p>
            <?php endif; ?>

        <?php endif; ?>
    </section>

        </article>
<aside class="event-sidebar">

<section class="event-section">

<form action="eventactions.php" method="POST">

    <input
        type="hidden"
        name="event_id"
        value="<?= (int)$event['id'] ?>">

    <?php if ((!in_array($user['id'], $participants_ids))): ?>

        <button
            class="event-button"
            type="submit"
            name="action"
            value="join">

            Partecipa

        </button>

    <?php else: ?>

        <button
            class="event-button"
            type="submit"
            name="action"
            value="leave">

            Cancella partecipazione

        </button>

    <?php endif; ?>


    <?php if ($user['id'] == $event['organizer_id']): ?>

        <button
            class="event-button danger"
            type="submit"
            name="action"
            value="delete">

            Cancella evento

        </button>

    <?php endif; ?>

</form>

</section>

</aside>
</section>
</main>