<?php

include_once 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    header('Location: login.html');
    exit();
}

$user_id = (int)$_SESSION['user']['id'];
// Chiudiamo la sessione in scrittura per evitare blocchi concorrenti (session lock)
session_write_close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $event_id = (int)($_POST['event_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (!$event_id) {
        header('Location: events.php');
        exit();
    }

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
                    $stmt = $pdo->prepare("INSERT OR REPLACE INTO event_participants (user_id, event_id, with_car, seats, car_id) VALUES (?, ?, 'true', ?, ?)");
                    try {
                        $stmt->execute([$user_id, $event_id, $seats, $user_id]);
                    } catch (PDOException $e) {
                        $error = 'Errore.';
                    }
                } else {
                    // Cerca un auto con posti liberi tra i partecipanti dell'evento
                    $stmt = $pdo->prepare("SELECT user_id, seats FROM event_participants WHERE event_id = ? AND (with_car = 'true' OR user_id = car_id)");
                    $stmt->execute([$event_id]);
                    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    $assigned_car_id = null;
                    if ($drivers) {
                        foreach ($drivers as $driver) {
                            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM event_participants WHERE event_id = ? AND car_id = ? AND user_id != ?");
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
                        $stmt = $pdo->prepare("INSERT OR REPLACE INTO event_participants (user_id, event_id, with_car, car_id) VALUES (?, ?, 'false', ?)");
                        try {
                            $stmt->execute([$user_id, $event_id, $assigned_car_id]);
                        } catch (PDOException $e) {
                            $error = 'Errore.';
                        }
                    } else {
                        // Inserisce in lista d'attesa
                        $stmt = $pdo->prepare("INSERT OR REPLACE INTO event_participants (user_id, event_id, with_car) VALUES (?, ?, 'false')");
                        try {
                            $stmt->execute([$user_id, $event_id]);
                        } catch (PDOException $e) {
                            $error = 'Errore.';
                        }
                    }
                }
            } else {
                $stmt = $pdo->prepare("INSERT OR REPLACE INTO event_participants (user_id, event_id) VALUES (?, ?)");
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
            //prima rimuoviamo i passeggeri
            try {
                $stmt = $pdo->prepare("UPDATE event_participants SET car_id = NULL WHERE car_id = ? AND event_id = ?");
                $stmt->execute([$user_id, $event_id]);
            } catch (PDOException $e) {
                $error = 'Errore.';
            }
            //poi rimuoviamo il guidatore
            try {
                $stmt = $pdo->prepare("DELETE FROM event_participants WHERE user_id = ? AND event_id = ?");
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
                $stmtDriver = $pdo->prepare("SELECT seats FROM event_participants WHERE event_id = ? AND (user_id = ? AND (with_car = 'true' OR user_id = car_id))");
                $stmtDriver->execute([$event_id, $target_car_id]);
                $driver = $stmtDriver->fetch(PDO::FETCH_ASSOC);

                if ($driver) {
                    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM event_participants WHERE event_id = ? AND car_id = ? AND user_id != ?");
                    $stmtCount->execute([$event_id, $target_car_id, $target_car_id]);
                    $passengerCount = (int)$stmtCount->fetchColumn();
                    $freeSeats = (int)$driver['seats'] - $passengerCount;

                    if ($freeSeats > 0) {
                        $stmtUpdate = $pdo->prepare("UPDATE event_participants SET car_id = ? WHERE user_id = ? AND event_id = ?");
                        $stmtUpdate->execute([$target_car_id, $user_id, $event_id]);
                    }
                }
            }
            header('Location: event.php?id=' . $event_id);
            exit();
            break;
        case 'delete':
            try {
                $stmt = $pdo->prepare("DELETE FROM event_participants WHERE event_id = ?");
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