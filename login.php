<?php
include 'db.php';
session_start();

if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT password FROM users WHERE email = ?");
    $stmt->execute([$username]);
    $user_password = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user_password && password_verify($password, $user_password['password'])) {

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Salvataggio sicuro e completo dei dati dell'utente in sessione
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'city' => $user['city'] ?? '',
            'birthday' => $user['birthday'] ?? '',
            'telegram' => $user['telegram'] ?? '',
            'event_organizer' => (bool)$user['event_organizer'],
            'admin' => (bool)$user['admin']
        ];
        //retrocompatibilità?
        //$_SESSION['user_id'] = (int)$user['id'];
        //$_SESSION['name'] = $user['name'];
        //$_SESSION['admin'] = (bool)$user['admin'];

        header('Location: events.php');
        exit();
    } else {
        $error = 'Credenziali non valide.';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to EvenTO</title>
</head>
<body>

<h2>Login</h2>
<form method="POST">
    <input type="text" name="email" placeholder="Email" required><br>
    <input type="password" name="password" placeholder="Password" required autocomplete="current-password"><br><br>
    <button type="submit">Login</button>
</form>
<?php if (isset($error)) echo "<p>$error</p>"; ?>
<br>
<a href="index.php">Home</a>
</body>
</html>