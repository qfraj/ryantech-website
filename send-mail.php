<?php
/**
 * RyanTech Rental Quote Mailer
 * Upload this file to your cPanel public_html folder alongside index.html
 * No configuration needed — uses cPanel's built-in mail server automatically
 * 
 * If you want to use SMTP credentials instead, see the SMTP section below.
 */

// ── Security: only allow POST requests ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Method not allowed']));
}

// ── CORS headers (allow your domain to call this script) ────────────────────
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');   // Replace * with https://ryantech.in after testing
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// ── Helper: sanitise input ───────────────────────────────────────────────────
function clean($val) {
    return htmlspecialchars(strip_tags(trim($val ?? '')));
}

// ── Read & validate form fields ──────────────────────────────────────────────
$name     = clean($_POST['name'] ?? '');
$phone    = clean($_POST['phone'] ?? '');
$email    = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$device   = clean($_POST['device'] ?? '');
$duration = clean($_POST['duration'] ?? '');
$message  = clean($_POST['message'] ?? '');

// Required field check
if (empty($name) || empty($phone) || empty($device) || empty($duration) || empty($message)) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Required fields are missing.']));
}

// Indian mobile number validation (10 digits, starts with 6-9)
if (!preg_match('/^[6-9][0-9]{9}$/', $phone)) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Invalid Indian mobile number.']));
}

// ── Build email ──────────────────────────────────────────────────────────────
$to      = 'info@ryantech.in';
$subject = 'New Rental Quote Request from ' . $name . ' — RyanTech';

$body  = "You have received a new rental quote request from your website.\n";
$body .= str_repeat('─', 50) . "\n\n";
$body .= "Name           : " . $name     . "\n";
$body .= "Phone/WhatsApp : +91 " . $phone  . "\n";
$body .= "Email          : " . ($email ?: 'Not provided') . "\n";
$body .= "Device Type    : " . $device   . "\n";
$body .= "Rental Duration: " . $duration . "\n\n";
$body .= "Requirements:\n" . $message . "\n\n";
$body .= str_repeat('─', 50) . "\n";
$body .= "Submitted on   : " . date('d M Y, h:i A') . " IST\n";
$body .= "Source         : Ryan Technologies Website (ryantech.in)\n";

// ── Mail headers ─────────────────────────────────────────────────────────────
$headers  = "From: RyanTech Website <noreply@ryantech.in>\r\n";
$headers .= "Reply-To: " . ($email ? $name . " <" . $email . ">" : $to) . "\r\n";
$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

// ── OPTION A: cPanel built-in mail() — works out of the box ─────────────────
//    This uses your cPanel server's Exim mail server. No credentials needed.
$sent = mail($to, $subject, $body, $headers);

// ── OPTION B: SMTP with your credentials (uncomment to use instead) ──────────
//    If built-in mail() doesn't work, use this block instead.
//    Requires PHPMailer — install via cPanel File Manager:
//    Download from https://github.com/PHPMailer/PHPMailer and upload to /phpmailer/
/*
require '/home/YOUR_CPANEL_USERNAME/public_html/phpmailer/src/PHPMailer.php';
require '/home/YOUR_CPANEL_USERNAME/public_html/phpmailer/src/SMTP.php';
require '/home/YOUR_CPANEL_USERNAME/public_html/phpmailer/src/Exception.php';

$mail = new PHPMailer\PHPMailer\PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = 'mail.ryantech.in';    // Your cPanel mail host
    $mail->SMTPAuth   = true;
    $mail->Username   = 'info@ryantech.in';     // Your email address
    $mail->Password   = 'YOUR_EMAIL_PASSWORD';  // Your cPanel email password
    $mail->SMTPSecure = 'ssl';                  // 'ssl' for port 465, 'tls' for 587
    $mail->Port       = 465;                    // 465 (SSL) or 587 (TLS)

    $mail->setFrom('noreply@ryantech.in', 'RyanTech Website');
    $mail->addAddress($to, 'Ryan Technologies');
    if ($email) $mail->addReplyTo($email, $name);

    $mail->Subject = $subject;
    $mail->Body    = $body;
    $mail->send();
    $sent = true;
} catch (Exception $e) {
    $sent = false;
    error_log('Mailer Error: ' . $mail->ErrorInfo);
}
*/

// ── Send confirmation email to customer ─────────────────────────────────────
if ($sent && $email) {
    $cust_subject = 'We received your rental request — Ryan Technologies';
    $cust_body    = "Dear " . $name . ",\n\n";
    $cust_body   .= "Thank you for reaching out to Ryan Technologies!\n\n";
    $cust_body   .= "We have received your rental quote request and our team will contact\n";
    $cust_body   .= "you within 1 hour at +91 " . $phone . ".\n\n";
    $cust_body   .= "Your Request Summary:\n";
    $cust_body   .= str_repeat('─', 40) . "\n";
    $cust_body   .= "Device Type    : " . $device   . "\n";
    $cust_body   .= "Rental Duration: " . $duration . "\n";
    $cust_body   .= "Requirements   : " . $message  . "\n";
    $cust_body   .= str_repeat('─', 40) . "\n\n";
    $cust_body   .= "Contact us anytime:\n";
    $cust_body   .= "📞 +91 82208 52448 / +91 81242 06050\n";
    $cust_body   .= "📞 044 2850 5247\n";
    $cust_body   .= "✉  info@ryantech.in\n";
    $cust_body   .= "🌐 www.ryantech.in\n\n";
    $cust_body   .= "Ryan Technologies\n";
    $cust_body   .= "G1, #4/608, V.O.C. Street, Kottivakkam, OMR, Chennai – 600041\n";

    $cust_headers  = "From: Ryan Technologies <info@ryantech.in>\r\n";
    $cust_headers .= "Reply-To: info@ryantech.in\r\n";
    $cust_headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    mail($email, $cust_subject, $cust_body, $cust_headers);
}

// ── Respond to browser ───────────────────────────────────────────────────────
if ($sent) {
    echo json_encode([
        'success' => true,
        'message' => 'Request submitted successfully.'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Mail delivery failed. Please call us directly at +91 82208 52448.'
    ]);
}
