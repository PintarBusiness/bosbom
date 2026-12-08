<?php
// send_order.php — prejem naročil party boxov, pošlje mail Boš? Bom.
header('Content-Type: application/json; charset=utf-8');

$TO = 'bosbom.streetfood@gmail.com';

function out($ok, $msg = '') { echo json_encode(['ok' => $ok, 'msg' => $msg], JSON_UNESCAPED_UNICODE); exit; }
function clean($v, $max = 200) {
    $v = trim(strip_tags((string)$v));
    $v = str_replace(["\r", "\n"], ' ', $v);
    return mb_substr($v, 0, $max);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Neveljavna zahteva.');
if (!empty($_POST['web'])) out(true); // honeypot: bot

$ime     = clean($_POST['ime'] ?? '', 60);
$priimek = clean($_POST['priimek'] ?? '', 60);
$tel     = clean($_POST['telefon'] ?? '', 30);
$email   = clean($_POST['email'] ?? '', 120);
$datum   = clean($_POST['datum'] ?? '', 20);
$opomba  = trim(strip_tags((string)($_POST['opomba'] ?? '')));
$opomba  = mb_substr($opomba, 0, 1000);

if ($ime === '' || $priimek === '' || $tel === '' || $email === '') out(false, 'Izpolnite vsa obvezna polja.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) out(false, 'Vnesite veljaven email naslov.');
if (strlen(preg_replace('/\D/', '', $tel)) < 8) out(false, 'Vnesite veljavno telefonsko številko.');

$items = json_decode($_POST['items'] ?? '[]', true);
if (!is_array($items) || !count($items) || count($items) > 10) out(false, 'Izberite vsaj en party box.');

$lines = [];
$sum = 0; $allPriced = true;
foreach ($items as $it) {
    $name = clean($it['name'] ?? '', 80);
    $qty  = (int)($it['qty'] ?? 0);
    $price = clean($it['price'] ?? '', 20);
    if ($name === '' || $qty < 1 || $qty > 99) continue;
    $pn = (float)str_replace(',', '.', preg_replace('/[^0-9,.]/', '', $price));
    if ($pn > 0) { $sum += $pn * $qty; $lines[] = "- {$qty} x {$name} ({$price}) = " . number_format($pn * $qty, 2, ',', '.') . " EUR"; }
    else { $allPriced = false; $lines[] = "- {$qty} x {$name}"; }
}
if (!count($lines)) out(false, 'Izberite vsaj en party box.');

$body  = "NOVO NAROČILO PARTY BOXOV\n=========================\n\n";
$body .= "Ime in priimek: $ime $priimek\n";
$body .= "Telefon: $tel\n";
$body .= "Email: $email\n";
$body .= "Željen datum: " . ($datum !== '' ? $datum : '-') . "\n\n";
$body .= "Naročeno:\n" . implode("\n", $lines) . "\n";
if ($allPriced && $sum > 0) $body .= "\nSkupaj: " . number_format($sum, 2, ',', '.') . " EUR\n";
$body .= "\nOpomba:\n" . ($opomba !== '' ? $opomba : '-') . "\n\n";
$body .= "Stranko pokličite za potrditev naročila.\n";

// Pošiljanje enako kot send_mail.php (isti From, base64 kodiranje)
$FROM = 'bosbom.streetfood@gmail.com';
$subject = '=?UTF-8?B?' . base64_encode("Novo naročilo party box — $ime $priimek") . '?=';

$headers  = "From: =?UTF-8?B?" . base64_encode('Boš? Bom. Spletna stran') . "?= <$FROM>\r\n";
$headers .= "Reply-To: $email\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "Content-Transfer-Encoding: base64\r\n";

$ok = mail($TO, $subject, base64_encode($body), $headers);

// Potrdilo stranki
if ($ok) {
    $subj2 = '=?UTF-8?B?' . base64_encode('Prejeli smo vaše naročilo — Boš? Bom.') . '?=';
    $body2  = "Pozdravljeni $ime,\n\n";
    $body2 .= "Hvala za vaše naročilo! Kmalu vas pokličemo za potrditev.\n\n";
    $body2 .= "Naročeno:\n" . implode("\n", $lines) . "\n";
    if ($allPriced && $sum > 0) $body2 .= "\nSkupaj: " . number_format($sum, 2, ',', '.') . " EUR\n";
    $body2 .= "\nLep pozdrav,\nEkipa Boš? Bom.";
    $h2  = "From: =?UTF-8?B?" . base64_encode('Boš? Bom.') . "?= <$FROM>\r\n";
    $h2 .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $h2 .= "Content-Transfer-Encoding: base64\r\n";
    mail($email, $subj2, base64_encode($body2), $h2);
}

out($ok, $ok ? '' : 'Napaka pri pošiljanju. Pokličite naju na 040 744 174.');
