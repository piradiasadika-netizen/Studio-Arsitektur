<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(403);
    exit("Akses tidak diizinkan.");
}

/* ================== CONFIG ================== */

// EMAIL
$toEmail = "studio@arsitektur.com"; // GANTI EMAIL TUJUAN
$emailSubject = "Pesan Baru dari Website Studio Arsitektur";

// WHATSAPP CLOUD API
$WA_TOKEN = "ACCESS_TOKEN_KAMU";
$WA_PHONE_ID = "PHONE_NUMBER_ID";
$WA_TO = "6281234567890"; // nomor WA tujuan (tanpa +)

/* ================== AMBIL DATA ================== */
$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$project = trim($_POST['project'] ?? '');
$message = trim($_POST['message'] ?? '');

/* ================== VALIDASI ================== */
if ($name === '' || $email === '' || $message === '') {
    header("Location: contact.html?status=invalid");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: contact.html?status=email_invalid");
    exit;
}

/* ================== FORMAT EMAIL ================== */
$emailBody  = "Nama      : $name\n";
$emailBody .= "Email     : $email\n";
$emailBody .= "Proyek    : $project\n\n";
$emailBody .= "Pesan:\n$message\n";

$emailHeaders  = "From: Studio Arsitektur <no-reply@arsitektur.com>\r\n";
$emailHeaders .= "Reply-To: $email\r\n";
$emailHeaders .= "Content-Type: text/plain; charset=UTF-8\r\n";

/* ================== KIRIM EMAIL ================== */
$emailSent = mail($toEmail, $emailSubject, $emailBody, $emailHeaders);

/* ================== KIRIM WHATSAPP ================== */
$waMessage =
"📐 *KONTAK PROYEK BARU*\n\n"
."👤 Nama: $name\n"
."📧 Email: $email\n"
."📌 Proyek: $project\n\n"
."📝 Pesan:\n$message";

$waData = [
    "messaging_product" => "whatsapp",
    "to" => $WA_TO,
    "type" => "text",
    "text" => [
        "body" => $waMessage
    ]
];

// ================= AUTO REPLY =================
$autoReply = [
    "messaging_product" => "whatsapp",
    "to" => preg_replace('/[^0-9]/', '', $_POST['phone'] ?? ''),
    "type" => "text",
    "text" => [
        "body" =>
        "Terima kasih telah menghubungi *Studio Arsitektur* 🏛️\n\n".
        "Pesan Anda telah kami terima.\n".
        "Tim kami akan menghubungi Anda dalam 1x24 jam.\n\n".
        "Salam,\nStudio Arsitektur"
    ]
];

$ch = curl_init("https://graph.facebook.com/v18.0/$WA_PHONE_ID/messages");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $WA_TOKEN",
    "Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($autoReply));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_exec($ch);
curl_close($ch);


$ch = curl_init("https://graph.facebook.com/v18.0/$WA_PHONE_ID/messages");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $WA_TOKEN",
    "Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($waData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_exec($ch);
curl_close($ch);

/* ================== REDIRECT ================== */
if ($emailSent) {
    header("Location: contact.html?status=success");
} else {
    header("Location: contact.html?status=error");
}
exit;
