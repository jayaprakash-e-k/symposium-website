<?php
include "config.php";
include "sympDetail.php";

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';


$mail = new PHPMailer(true);

$mail->isSMTP();

if ($mailTransport === "gmail") {
    // Production: Gmail SMTP, credentials from the `admin` table
    $mail->Host = "smtp.gmail.com";
    $mail->SMTPAuth = true;
    $mail->Username = $sympEmail;
    $mail->Password = $sympAppPass;
    $mail->SMTPSecure = "ssl";
    $mail->Port = 465;
} else {
    // Local development: Mailpit catches every message (no auth, no TLS)
    $mail->Host = $mailpitHost;
    $mail->SMTPAuth = false;
    $mail->SMTPSecure = "";
    $mail->SMTPAutoTLS = false;
    $mail->Port = $mailpitPort;
}
