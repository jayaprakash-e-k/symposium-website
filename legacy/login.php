<?php
session_start();
include "config.php";
include "mail.php";
include "sympDetail.php";

if (isset($_POST['uname']) && isset($_POST['password'])) {

    function validate($data)
    {
        $data = trim($data);
        $data = stripcslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }
}

// Getting the user inputs and validating it
$uname = validate($_POST['uname']);
$pass = validate($_POST['password']);

if ($uname == '') {
    header("Location: index.php?msg=err");
} else if ($pass == '') {
    header("Location: index.php?msg=error");
}


$user            = "SELECT * FROM users WHERE EMAIL='$uname'";
$co_ordi         = "SELECT * FROM coordinator WHERE EMAIL='$uname'";
$admin           = "SELECT * FROM admin WHERE EMAIL='$uname'";
$user_result     = mysqli_query($conn, $user);
$co_ordi_result  = mysqli_query($conn, $co_ordi);
$admin_result    = mysqli_query($conn, $admin);

// User login validation
if (mysqli_num_rows($user_result) === 1) {

    // Fetching the user data
    $row = mysqli_fetch_assoc($user_result);

    // Verifying the password with the hashed password
    if (password_verify($pass, $row['PASS'])) {
        // Setting the session variables
        $_SESSION['EMAIL'] = $row['EMAIL'];
        $_SESSION['NAME'] = $row['NAME'];
        $_SESSION['ID'] = $row['ID'];
        $_SESSION['privilage'] = "user";
        $_SESSION['log'] = 1;
        $_SESSION['last_sign'] = time();

        // Checking if the user is verified or not
        if ($row['VERIFY'] == 0) {
            $code = rand(100000, 999999);

            // Body of the mail
            $email_var = array(
                "code" => $code,
                "event" => $sympName." ".$sympYear,
            );
            $body = file_get_contents("mail_templates/otp_mail.html");
            foreach ($email_var as $key => $value) {
                $body = str_replace("{{" . $key . "}}", $value, $body);
            }

            // Sending the verification code to the user
            $mail->setFrom( $sympEmail, $sympName." ".$sympYear);
            $mail->addAddress($row['EMAIL'], $row['NAME']);
            $mail->isHTML(true);

            $mail->Subject = "Your Verification Code - " . $code;
            $mail->msgHTML($body);

            // Updating the verification code in the database
            mysqli_query($conn, "UPDATE users SET OTP='$code' WHERE ID='{$row['ID']}'");

            if ($mail->send()) {
                header("Location: verify_mail.php");
            }
        }
        // If the user is verified then redirecting to the user page
        else {
            header("Location: user/participant.php");
        }
        exit();
    } 
    // If the password is incorrect then redirecting to the login page
    else {
        header("Location: index.php?msg=failed");
    }
}
// Co ordinator login validation
else if (mysqli_num_rows($co_ordi_result) === 1) {

    // Fetching coordinator details
    $row = mysqli_fetch_assoc($co_ordi_result);

    // Verifying the user password with the hashed password
    if (password_verify($pass, $row['PASS'])) {
        // Setting the session variables
        $_SESSION['EMAIL'] = $row['EMAIL'];
        $_SESSION['NAME'] = $row['NAME'];
        $_SESSION['ID'] = $row['ROLLNO'];
        $_SESSION['POSITION'] = $row['POSITION'];
        $_SESSION['EVE'] = $row['EVENT'];
        $_SESSION['privilage'] = "coordinator";
        $_SESSION['log'] = 1;
        $_SESSION['last_sign'] = time();

        header("Location: coordinator/coordinator.php");
        exit();
    } 
    // Redirect to login page if psasword verification fails
    else {
        header("Location: index.php?msg=failed");
    }
}
// Admin login validation
else if (mysqli_num_rows($admin_result) === 1) {
    // Fetching admin details
    $row = mysqli_fetch_assoc($admin_result);

    // Verifying th e admin password with the hashed password
    if (password_verify($pass, $row['PASS'])) {
        // Setting session variables
        $_SESSION['EMAIL'] = $row['EMAIL'];
        $_SESSION['NAME'] = $row['NAME'];
        $_SESSION['ID'] = $row['ID'];
        $_SESSION['EVE'] = "admin";
        $_SESSION['privilage'] = "admin";
        $_SESSION['log'] = 1;
        $_SESSION['last_sign'] = time();

        header("Location: admin/admin.php");
        exit();
    } else {
        header("Location: index.php?msg=failed");
    }
}
// if the email entered is not found in any table it is redirected to the register page
else if (mysqli_num_rows($user_result) == 0 && mysqli_num_rows($co_ordi_result) == 0 && mysqli_num_rows($admin_result) == 0) {
    header("Location: index.php?msg=failed");
}
