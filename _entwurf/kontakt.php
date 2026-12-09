<?php
// Einfaches Kontaktformular für honesta.ch
// Empfänger hier anpassen:
$empfaenger = 'info@honesta.ch';
$absender   = 'website@honesta.ch'; // Absender-Adresse der eigenen Domain (wichtig für Zustellbarkeit)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kontakt.html');
    exit;
}

// Spamschutz 1: verstecktes Feld muss leer bleiben
if (!empty($_POST['website'])) {
    header('Location: kontakt.html?status=ok#formular');
    exit;
}
// Spamschutz 2: Formular muss mindestens 3 Sekunden offen gewesen sein
$t = isset($_POST['t']) ? (int)$_POST['t'] : 0;
if ($t > 0 && (time() - (int)($t / 1000)) < 3) {
    header('Location: kontakt.html?status=ok#formular');
    exit;
}

$name      = trim(str_replace(["\r", "\n"], ' ', $_POST['name'] ?? ''));
$email     = trim($_POST['email'] ?? '');
$nachricht = trim($_POST['nachricht'] ?? '');

if ($name === '' || $nachricht === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || mb_strlen($name) > 200 || mb_strlen($nachricht) > 5000) {
    header('Location: kontakt.html?status=fehler#formular');
    exit;
}

$betreff = '=?UTF-8?B?' . base64_encode('Kontaktanfrage Website: ' . $name) . '?=';
$text  = "Neue Anfrage über honesta.ch\n\n";
$text .= "Name: $name\n";
$text .= "E-Mail: $email\n\n";
$text .= "Nachricht:\n$nachricht\n";

$headers  = "From: Honesta Website <$absender>\r\n";
$headers .= "Reply-To: $email\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$ok = mail($empfaenger, $betreff, $text, $headers, '-f' . $absender);
header('Location: kontakt.html?status=' . ($ok ? 'ok' : 'fehler') . '#formular');
exit;
