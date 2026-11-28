<?php
session_start();
include "config.php";
include "mail.php";
include "sympDetail.php";

// Getting Session Varibles if is set
if(isset($_SESSION['EMAIL'])){
    $email = $_SESSION['EMAIL'];
    $table = $_SESSION['table'];
}

if (isset($_SESSION['ID'])) {
    $id = $_SESSION['ID'];
    $res = mysqli_query($conn, "SELECT NAME, EMAIL FROM users WHERE ID='$id'");

    if (mysqli_num_rows($res) > 0) {
        $user = mysqli_fetch_assoc($res);
        $email = $user['EMAIL'];
        $table = "users";
    }
}

$code = rand(100000, 999999);

$email_var = array(
    "otp" => $code,
    "event" => $sympName." ".$sympYear,
);
$body = file_get_contents("mail_templates/otp_mail.html");
foreach ($email_var as $key => $value) {
    $body = str_replace("{{" . $key . "}}", $value, $body);
}

$mail->setFrom( $sympEmail, $sympName." ".$sympYear);
$mail->addAddress($email);
$mail->isHTML(true);

$mail->Subject = "Your Verification Code - " . $code;
$mail->msgHTML($body);

mysqli_query($conn, "UPDATE {$table} SET OTP='$code' WHERE EMAIL='$email'");

if ($mail->send()) {
    header("Location: verify_mail.php");
}
