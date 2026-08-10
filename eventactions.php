<?php

include 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        $stmtUser = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmtUser->execute([$_SESSION['user']]);
        $_SESSION['user_id'] = (int)$stmtUser->fetchColumn();
    }
    $user_id = $_SESSION['user_id'];
    $event_id = $_POST['event_id'];
    $action = $_POST['action'];

    #leggo i dettagli dell'evento
    $stmt = $pdo->prepare("SELECT car_needed FROM events WHERE id = ?");
    $stmt->execute([$event_id]);
    $car_needed = $stmt->fetchColumn();

    switch ($action) {
        case 'join':
            if ($car_needed === 'true' || $car_needed === true || $car_needed == '1') {
                // Se l'evento richiede auto e l'utente non ha ancora specificato le opzioni (es. clic su 'Partecipa' in event.php), reindirizza a car.php
                if (!isset($_POST['car_option']) && !isset($_POST['join'])) {
                    header('Location: car.php?id=' . $event_id);
                    exit();
                }

                $car_option = $_POST['car_option'] ?? (($_POST['join'] == 2) ? 'offer_car' : 'need_ride');

                if ($car_option === 'offer_car') {
                    $seats = isset($_POST['seats']) ? max(1, (int)$_POST['seats']) : 3;
                    $stmt = $pdo->prepare("INSERT INTO partecipations (user_id, event_id, with_car, seats, car_id) VALUES (?, ?, 'true', ?, ?)");
                    try {
                        $stmt->execute([$user_id, $event_id, $seats, $user_id]);
                    } catch (PDOException $e) {
                        $error = 'Errore.';
                    }
                } else {
                    // Cerca un auto con posti liberi tra i partecipanti dell'evento
                    $stmt = $pdo->prepare("SELECT user_id, seats FROM partecipations WHERE event_id = ? AND (with_car = 'true' OR user_id = car_id)");
                    $stmt->execute([$event_id]);
                    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    $assigned_car_id = null;
                    if ($drivers) {
                        foreach ($drivers as $driver) {
                            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM partecipations WHERE event_id = ? AND car_id = ? AND user_id != ?");
                            $stmtCount->execute([$event_id, $driver['user_id'], $driver['user_id']]);
                            $passengerCount = (int)$stmtCount->fetchColumn();
                            $freeSeats = (int)$driver['seats'] - $passengerCount;

                            if ($freeSeats > 0) {
                                $assigned_car_id = $driver['user_id'];
                                break;
                            }
                        }
                    }

                    if ($assigned_car_id) {
                        $stmt = $pdo->prepare("INSERT INTO partecipations (user_id, event_id, with_car, car_id) VALUES (?, ?, 'false', ?)");
                        try {
                            $stmt->execute([$user_id, $event_id, $assigned_car_id]);
                        } catch (PDOException $e) {
                            $error = 'Errore.';
                        }
                    } else {
                        // Inserisce in lista d'attesa
                        $stmt = $pdo->prepare("INSERT INTO partecipations (user_id, event_id, with_car) VALUES (?, ?, 'false')");
                        try {
                            $stmt->execute([$user_id, $event_id]);
                        } catch (PDOException $e) {
                            $error = 'Errore.';
                        }
                    }
                }
            } else {
                $stmt = $pdo->prepare("INSERT INTO partecipations (user_id, event_id) VALUES (?, ?)");
                try {
                    $stmt->execute([$user_id, $event_id]);
                } catch (PDOException $e) {
                    $error = 'Errore.';
                }
            }
            header('Location: event.php?id=' . $event_id);
            exit();
            break;

        case 'leave':
            try {
                $stmt = $pdo->prepare("DELETE FROM partecipations WHERE user_id = ? AND event_id = ?");
                $stmt->execute([$user_id, $event_id]);
                header('Location: event.php?id=' . $event_id);
                exit();
            } catch (PDOException $e) {
                $error = 'Errore.';
            }
            break;

        case 'change_car':
            if (isset($_POST['car_id'])) {
                $target_car_id = (int)$_POST['car_id'];

                // Verifica che l'auto del guidatore abbia effettivamente posti liberi
                $stmtDriver = $pdo->prepare("SELECT seats FROM partecipations WHERE event_id = ? AND (user_id = ? AND (with_car = 'true' OR user_id = car_id))");
                $stmtDriver->execute([$event_id, $target_car_id]);
                $driver = $stmtDriver->fetch(PDO::FETCH_ASSOC);

                if ($driver) {
                    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM partecipations WHERE event_id = ? AND car_id = ? AND user_id != ?");
                    $stmtCount->execute([$event_id, $target_car_id, $target_car_id]);
                    $passengerCount = (int)$stmtCount->fetchColumn();
                    $freeSeats = (int)$driver['seats'] - $passengerCount;

                    if ($freeSeats > 0) {
                        $stmtUpdate = $pdo->prepare("UPDATE partecipations SET car_id = ? WHERE user_id = ? AND event_id = ?");
                        $stmtUpdate->execute([$target_car_id, $user_id, $event_id]);
                    }
                }
            }
            header('Location: event.php?id=' . $event_id);
            exit();
            break;
        case 'delete':
            try {
                $stmt = $pdo->prepare("DELETE FROM partecipations WHERE event_id = ?");
                $stmt->execute([$event_id]);
            } catch (PDOException $e) {
                $error = 'Errore.';
            }
            try {
                $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
                $stmt->execute([$event_id]);
                header('Location: events.php');
                exit();
            } catch (PDOException $e) {
                $error = 'Errore.';
            }
            break;
    }
}
?>