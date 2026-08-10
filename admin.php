<?php
include_once 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Controllo di sicurezza: verifichiamo che l'utente sia loggato e sia Admin
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}

$stmt_me = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$me = $stmt_me->fetch(PDO::FETCH_ASSOC);

if (!$me || !$me['admin']) {
    header('Location: index.php');
    exit();
}

$msg_success = '';
$msg_error = '';

// 2. Gestione Azioni Admin (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // Action: Toggle Ruolo Organizzatore
    if ($action === 'toggle_organizer' && isset($_POST['target_user_id'])) {
        $target_id = (int)$_POST['target_user_id'];
        $stmt = $pdo->prepare("UPDATE users SET event_organizer = NOT event_organizer WHERE id = ?");
        $stmt->execute([$target_id]);
        $msg_success = "Stato 'Organizzatore Eventi' aggiornato con successo.";
    }

    // Action: Toggle Ruolo Admin
    elseif ($action === 'toggle_admin' && isset($_POST['target_user_id'])) {
        $target_id = (int)$_POST['target_user_id'];
        if ($target_id === (int)$me['id']) {
            $msg_error = "Impossibile rimuovere il proprio ruolo di Amministratore.";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET admin = NOT admin WHERE id = ?");
            $stmt->execute([$target_id]);
            $msg_success = "Stato 'Amministratore' aggiornato con successo.";
        }
    }

    // Action: Reset Password Utente
    elseif ($action === 'reset_password' && isset($_POST['target_user_id'], $_POST['new_password'])) {
        $target_id = (int)$_POST['target_user_id'];
        $new_pwd = trim($_POST['new_password']);

        if (strlen($new_pwd) < 4) {
            $msg_error = "La nuova password deve contenere almeno 4 caratteri.";
        } else {
            $hashed = password_hash($new_pwd, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $target_id]);
            $msg_success = "Password resettata con successo.";
        }
    }

    // Action: Elimina Utente
    elseif ($action === 'delete_user' && isset($_POST['target_user_id'])) {
        $target_id = (int)$_POST['target_user_id'];
        if ($target_id === (int)$me['id']) {
            $msg_error = "Non puoi eliminare il tuo stesso account mentre sei connesso!";
        } else {
            $pdo->prepare("DELETE FROM partecipations WHERE user_id = ?")->execute([$target_id]);
            $pdo->prepare("DELETE FROM events WHERE organizer_id = ?")->execute([$target_id]);
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$target_id]);
            $msg_success = "Utente ed i relativi dati correlati eliminati con successo.";
        }
    }

    // Action: Elimina Evento
    elseif ($action === 'delete_event' && isset($_POST['target_event_id'])) {
        $target_event_id = (int)$_POST['target_event_id'];
        $pdo->prepare("DELETE FROM partecipations WHERE event_id = ?")->execute([$target_event_id]);
        $pdo->prepare("DELETE FROM events WHERE id = ?")->execute([$target_event_id]);
        $msg_success = "Evento eliminato con successo.";
    }
}

// 3. Recupero Statistiche Dashboard
$count_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$count_organizers = $pdo->query("SELECT COUNT(*) FROM users WHERE event_organizer = 1")->fetchColumn();
$count_admins = $pdo->query("SELECT COUNT(*) FROM users WHERE admin = 1")->fetchColumn();
$count_events = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();

// 4. Recupero Elenco Utenti ed Eventi
$stmt_users = $pdo->query("SELECT id, name, email, city, event_organizer, admin FROM users ORDER BY id DESC");
$all_users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

$stmt_events = $pdo->query("SELECT e.*, u.name as organizer_name FROM events e LEFT JOIN users u ON e.organizer_id = u.id ORDER BY e.id DESC");
$all_events = $stmt_events->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EvenTO - Pannello Amministrazione</title>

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
        <h1>Pannello Amministrazione ⚡</h1>
        <p>Gestisci gli utenti, i ruoli e la moderazione degli eventi di EvenTO.</p>

        <?php if ($msg_success): ?>
            <p style="color: green;"><strong><?= htmlspecialchars($msg_success) ?></strong></p>
        <?php endif; ?>

        <?php if ($msg_error): ?>
            <p style="color: red;"><strong><?= htmlspecialchars($msg_error) ?></strong></p>
        <?php endif; ?>

        <!-- Statistiche Rapide -->
        <div class="events" style="margin-top: 1.5rem; margin-bottom: 2rem;">
            <article class="event-card">
                <div class="meta">Totale Utenti</div>
                <h2><?= (int)$count_users ?></h2>
            </article>
            <article class="event-card">
                <div class="meta">Organizzatori</div>
                <h2><?= (int)$count_organizers ?></h2>
            </article>
            <article class="event-card">
                <div class="meta">Amministratori</div>
                <h2><?= (int)$count_admins ?></h2>
            </article>
            <article class="event-card">
                <div class="meta">Eventi Creati</div>
                <h2><?= (int)$count_events ?></h2>
            </article>
        </div>

        <!-- Sezione Gestione Utenti -->
        <div class="event-section" style="margin-bottom: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
                <h2>Gestione Utenti (<?= count($all_users) ?>)</h2>
                <input type="text" id="searchUser" placeholder="Cerca nome o email..." onkeyup="filterUsers()">
            </div>

            <div style="overflow-x: auto;">
                <table width="100%" id="usersTable">
                    <thead>
                        <tr style="text-align: left; border-bottom: 2px solid #ddd;">
                            <th style="padding: 8px;">ID</th>
                            <th style="padding: 8px;">Nome</th>
                            <th style="padding: 8px;">Email</th>
                            <th style="padding: 8px;">Città</th>
                            <th style="padding: 8px;">Ruoli</th>
                            <th style="padding: 8px;">Azioni</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_users as $u): ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 8px;">#<?= (int)$u['id'] ?></td>
                                <td style="padding: 8px;"><strong><?= htmlspecialchars($u['name'] ?? '-') ?></strong></td>
                                <td style="padding: 8px;"><?= htmlspecialchars($u['email']) ?></td>
                                <td style="padding: 8px;"><?= htmlspecialchars($u['city'] ?? '-') ?></td>
                                <td style="padding: 8px;">
                                    <span class="meta">
                                        <?php if ($u['admin']): ?>[Admin]<?php endif; ?>
                                        <?php if ($u['event_organizer']): ?>[Organizzatore]<?php endif; ?>
                                        <?php if (!$u['admin'] && !$u['event_organizer']): ?>[Utente]<?php endif; ?>
                                    </span>
                                </td>
                                <td style="padding: 8px;">
                                    <!-- Toggle Organizzatore -->
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="toggle_organizer">
                                        <input type="hidden" name="target_user_id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit">
                                            <?= $u['event_organizer'] ? 'Revoca Org' : 'Rendi Org' ?>
                                        </button>
                                    </form>

                                    <!-- Toggle Admin -->
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="toggle_admin">
                                        <input type="hidden" name="target_user_id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" <?= $u['id'] == $me['id'] ? 'disabled' : '' ?>>
                                            <?= $u['admin'] ? 'Revoca Admin' : 'Rendi Admin' ?>
                                        </button>
                                    </form>

                                    <!-- Form Reset Password Inline (Details) -->
                                    <details style="display:inline-block; margin-left: 4px;">
                                        <summary style="cursor:pointer; display:inline;">🔑 Password</summary>
                                        <form method="POST" style="margin-top: 4px;">
                                            <input type="hidden" name="action" value="reset_password">
                                            <input type="hidden" name="target_user_id" value="<?= (int)$u['id'] ?>">
                                            <input type="password" name="new_password" required placeholder="Nuova password" minlength="4">
                                            <button type="submit">Salva</button>
                                        </form>
                                    </details>

                                    <!-- Form Elimina Utente -->
                                    <?php if ($u['id'] != $me['id']): ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Sei sicuro di voler ELIMINARE l\'utente <?= htmlspecialchars(addslashes($u['name'] ?? $u['email'])) ?>?');">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="target_user_id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit">
                                                Elimina
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sezione Moderazione Eventi -->
        <div class="event-section">
            <h2>Moderazione Eventi (<?= count($all_events) ?>)</h2>

            <div style="overflow-x: auto; margin-top: 1rem;">
                <table width="100%">
                    <thead>
                        <tr style="text-align: left; border-bottom: 2px solid #ddd;">
                            <th style="padding: 8px;">ID</th>
                            <th style="padding: 8px;">Titolo Evento</th>
                            <th style="padding: 8px;">Data</th>
                            <th style="padding: 8px;">Città</th>
                            <th style="padding: 8px;">Organizzatore</th>
                            <th style="padding: 8px;">Azioni</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($all_events)): ?>
                            <tr>
                                <td colspan="6" style="padding: 12px; text-align: center; color: #888;">Nessun evento presente.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($all_events as $ev): ?>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 8px;">#<?= (int)$ev['id'] ?></td>
                                    <td style="padding: 8px;">
                                        <a href="event.php?id=<?= (int)$ev['id'] ?>">
                                            <?= htmlspecialchars($ev['name']) ?>
                                        </a>
                                    </td>
                                    <td style="padding: 8px;"><?= htmlspecialchars($ev['date'] ? date('d/m/Y', strtotime($ev['date'])) : '-') ?></td>
                                    <td style="padding: 8px;"><?= htmlspecialchars($ev['city']) ?></td>
                                    <td style="padding: 8px;"><?= htmlspecialchars($ev['organizer_name'] ?? 'Sconosciuto') ?></td>
                                    <td style="padding: 8px;">
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Sei sicuro di voler eliminare l\'evento &quot;<?= htmlspecialchars(addslashes($ev['name'])) ?>&quot;?');">
                                            <input type="hidden" name="action" value="delete_event">
                                            <input type="hidden" name="target_event_id" value="<?= (int)$ev['id'] ?>">
                                            <button type="submit">
                                                Elimina Evento
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <footer>
        Footer
    </footer>

    <script>
        // Gestione Menu Mobile
        const hamburgerButton = document.getElementById('hamburger-button');
        const headerLinks = document.querySelectorAll('header .container .menu a');
        headerLinks.forEach((link) => {
            link.addEventListener('click', () => hamburgerButton.checked = false);
        });

        // Filtro ricerca utenti
        function filterUsers() {
            const input = document.getElementById('searchUser').value.toLowerCase();
            const rows = document.querySelectorAll('#usersTable tbody tr');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(input) ? '' : 'none';
            });
        }
    </script>
</body>

</html>
