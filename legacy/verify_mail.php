<?php
session_start();
include "config.php";
include "sympDetail.php";
include "mail.php";

$email = $_SESSION['EMAIL'];

if (isset($_POST['submit'])) {
    $code = $_POST['otp'];

    $res = mysqli_query($conn, "SELECT OTP FROM users WHERE EMAIL='$email'");
    $row = mysqli_fetch_assoc($res);

    if (mysqli_num_rows($res) > 0) {
        if ($code == $row['OTP']) {
            mysqli_query($conn, "UPDATE users SET VERIFY='1' WHERE EMAIL='$email'");
            
            $email_var = array(
                "symposiumId" => $_SESSION['ID'],
                "name" => $_SESSION['NAME'],
                "event" => $sympName." ".$sympYear,
                "eventDate" => $sympDate,
                "eventVenue" => "CSE Department, Erode Sengunthar Engineering College",
                "facultyCoordinator1" => $sympFac1 . " - " . $sympFac1Num,
                "facultyCoordinator2" => $sympFac2 . " - " . $sympFac2Num,
                "studentCoordinator1" => $sympStd1 . " - " . $sympStd1Num,
                "studentCoordinator2" => $sympStd1 . " - " . $sympStd2Num,
                "insta" => $sympIn,
                "whatsapp" => $sympWa,
            );
            
            $body = file_get_contents("mail_templates/registration.html");
            foreach ($email_var as $key => $value) {
                $body = str_replace('{{' . $key . '}}', $value, $body);
            }
            
            $mail->setFrom( $sympEmail, $sympName . " " . $sympYear);
            $mail->addAddress($email);
            $mail->isHTML(true);

            $mail->Subject = "Thank You for Registering for " . $sympName . " " . $sympYear;
            $mail->msgHTML($body);
            
            if ($mail->send()){
                header("Location: user/participant.php");
            } else {
                header("Location: user/participant.php");
            }
        } else
            $error['msg'] = "wrong";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Registered Mail</title>
    <link rel="icon" href="img/logo/title_logo.png">
    <link rel="stylesheet" href="css/style.css?<?php echo time(); ?>">
</head>

<body>
    <h1 style="margin-top: 80px;"><a href="https://erode-sengunthar.ac.in/">ERODE SENGUNTHAR<br><span>ENGINEERING COLLEGE </span> <br>
            <h3>(An Autonomous Institution)</h3>
        </a></h1><br>
    <h2 class="logo"><?php echo $sympName; ?> <span><?php echo $sympYear; ?></span></h2><br>
    <div class="forget_box">
        <br>
        <h3>OTP Verification</h3>
        <?php
        if (isset($error['msg']) && $error['msg'] == 'wrong') {
            echo "<span id='errMsg'>Incorrect OTP.</span><br>";
        }
        unset($error);
        ?>
        <span id="sucMsg">Please verify your E-Mail Id before Log In</span>

        <form method="post" class="form">
            <span>We've sent a verification code to your email - <strong><?php echo $email; ?></strong> <a href="changemail.php">Change</a></span>
            <br><input type="number" name="otp" placeholder="Enter OTP" autocomplete="off" required><br><br>
            <button type="submit" name="submit">Verify</button><br><br>
            <span>Not yet received ? <a href="resendOTP.php">Resend OTP</a></span>
        </form>
    </div>
</body>

</html>