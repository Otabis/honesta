<?php
// Kontaktformular honesta.ch
declare(strict_types=1);

$empfaenger = 'info@honesta.ch';
$absender   = 'website@honesta.ch';   // Absender der eigenen Domain (SPF/DMARC)
$maxProStd  = 5;                       // max. Anfragen pro IP und Stunde
$minSek     = 4;                       // Mindest-Ausfüllzeit in Sekunden

header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');

function zurueck(string $status): void {
    header('Location: kontakt.html?status=' . $status . '#formular', true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: kontakt.html', true, 303);
    exit;
}

// Nur Anfragen von der eigenen Seite (wenn der Browser einen Origin/Referer sendet)
$host = $_SERVER['HTTP_HOST'] ?? '';
$herkunft = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
if ($herkunft !== '' && parse_url($herkunft, PHP_URL_HOST) !== $host) {
    zurueck('fehler');
}

// Spamschutz: Honeypot muss leer sein (Bots bekommen trotzdem "ok")
if (!empty($_POST['website'])) {
    zurueck('ok');
}

// Spamschutz: Mindest-Ausfüllzeit (Zeitstempel vom Browser, in ms)
$t = isset($_POST['t']) && ctype_digit((string)$_POST['t']) ? (int)((int)$_POST['t'] / 1000) : 0;
$jetzt = time();
if ($t === 0 || ($jetzt - $t) < $minSek || ($jetzt - $t) > 86400) {
    zurueck('ok');
}

// Rate-Limit pro IP (Datei im temporären Verzeichnis, IP nur gehasht)
$ip = $_SERVER['REMOTE_ADDR'] ?? '0';
$datei = rtrim(sys_get_temp_dir(), '/\\') . '/honesta_kontakt_' . hash('sha256', $ip . 'honesta') . '.json';
$zeiten = [];
if (is_file($datei)) {
    $zeiten = json_decode((string)@file_get_contents($datei), true) ?: [];
}
$zeiten = array_values(array_filter($zeiten, fn($z) => is_int($z) && $z > $jetzt - 3600));
if (count($zeiten) >= $maxProStd) {
    zurueck('fehler');
}

// Eingaben prüfen
$ohneUmbruch = fn(string $s): string => trim(preg_replace('/[\r\n\t\x00-\x1F\x7F]+/', ' ', $s));
$name      = $ohneUmbruch((string)($_POST['name'] ?? ''));
$email     = $ohneUmbruch((string)($_POST['email'] ?? ''));
$nachricht = trim(str_replace("\0", '', (string)($_POST['nachricht'] ?? '')));

if ($name === '' || mb_strlen($name) > 200
    || $email === '' || mb_strlen($email) > 200 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || $nachricht === '' || mb_strlen($nachricht) > 5000) {
    zurueck('fehler');
}

// E-Mail zusammenstellen (Benutzereingaben nie ungefiltert in Header)
$betreff = '=?UTF-8?B?' . base64_encode('Kontaktanfrage Website: ' . mb_substr($name, 0, 80)) . '?=';
$text  = "Neue Anfrage über das Kontaktformular von honesta.ch\n\n";
$text .= "Name: {$name}\n";
$text .= "E-Mail: {$email}\n";
$text .= 'Datum: ' . date('d.m.Y H:i') . "\n\n";
$text .= "Nachricht:\n{$nachricht}\n";

$headers  = "From: Honesta Website <{$absender}>\r\n";
$headers .= "Reply-To: {$email}\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "Content-Transfer-Encoding: 8bit\r\n";

$ok = mail($empfaenger, $betreff, $text, $headers, '-f' . $absender);

if ($ok) {
    $zeiten[] = $jetzt;
    @file_put_contents($datei, json_encode($zeiten), LOCK_EX);
}
zurueck($ok ? 'ok' : 'fehler');
