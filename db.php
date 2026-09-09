<?php
// includes/db.php

$dsn = 'sqlite:' . __DIR__ . '/database.db';
try {
    $pdo = new PDO($dsn, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    $pdo->exec("PRAGMA busy_timeout = 5000;");
    $pdo->exec("PRAGMA foreign_keys = ON;");

    // Tentativo di impostare la modalità WAL (Write-Ahead Logging)
    try {
        $pdo->exec("PRAGMA journal_mode = WAL;");
    } catch (PDOException $e) {
        // Ignora se il database è momentaneamente occupato da un'altra transazione
    }

} catch (PDOException $e) {
    echo 'Errore connessione al database: ' . $e->getMessage();
    exit();
}
?>