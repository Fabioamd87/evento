<?php
include 'db.php';
session_start();

#get logged user info to create events
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit();
}else{
    $user = $_SESSION['user'];
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    #get user from session
    $name = $_POST['name'];
    $car_needed = $_POST['car_needed'];
    $venue_name = $_POST['venue_name'];
    $address = $_POST['address'];
    $city = $_POST['city'];
    $postal_code = $_POST['postal_code'];
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];


    $start = date('Y-m-d H:i:s', strtotime($_POST['start_datetime']));
    $end = date('Y-m-d H:i:s', strtotime($_POST['end_datetime']));

    $stmt = $pdo->prepare("INSERT INTO events (organizer_id, name, car_needed, venue_name, address, city, postal_code, latitude,  longitude, start_datetime, end_datetime) VALUES (?, ?, ?, ?, ?, ?, ?, ? ,? ,? ,?)");

    try {
        $stmt->execute([$user['id'], $name, $car_needed, $venue_name, $address, $city, $postal_code, $latitude, $longitude, $start, $end]);
        header('Location: events.php');
        exit();
    } catch (PDOException $e) {
        $error = 'Errore di inserimento.';
    }
}
?>