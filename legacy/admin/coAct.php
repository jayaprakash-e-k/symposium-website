<?php
session_start();
include "../config.php";
include "../autologout.php";
include "../sympDetail.php";
include "../mail.php";

function validate($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

if (isset($_POST['roll'])) {
    $roll = $_POST['roll'];
}

// Add Coordinator
if (isset($_POST['action']) && $_POST['action'] == "ADD") {
    $roll  = $_POST['roll'];
    $name  = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $dep   = $_POST['dep'];
    $event = $_POST['event'];
    $pass  = $_POST['pass'];
    $pos   = $_POST['position'];

    // Password Before Hashing
    $normal_pass = $pass;
    // Password Hashing
    $pass     = password_hash($pass, PASSWORD_BCRYPT, ["cost"=>12]);

    $check  = "SELECT * FROM coordinator WHERE ROLLNO='$roll'";
    $insert = "INSERT INTO coordinator ( ROLLNO, NAME, EMAIL, PHONE, PASS, POSITION, DEPARTMENT, EVENT) VALUES ( '$roll', '$name', '$email', '$phone', '$pass', '$pos','$dep', '$event')";

    if (mysqli_num_rows(mysqli_query($conn, $check)) == 0) {
        mysqli_query($conn, $insert);

        // Mail to Coordinator
        // Body Content
        $eventDetails = mysqli_fetch_assoc(mysqli_query( $conn, "SELECT * FROM event WHERE EVENTS='$event'"));
        $body = file_get_contents("../mail_templates/coordinator_add.html");
        $email_vars = array(
            "name" => $name,
            "username" => $email,
            "password" => $normal_pass,
            "symp" => $sympName . ' ' . $sympYear,
            "event" => $eventDetails['EVENTS'],
            "date" => $eventDetails['DATE'],
            "venue" => $eventDetails['VENUE']
        );
        foreach ($email_vars as $key => $value) {
            $body = str_replace("{{".$key."}}", $value, $body);
        }

        // Mail Configuration
        $mail->setFrom($sympEmail, $sympName.' '.$sympYear);
        $mail->isHTML(true);

        $mail->addAddress($email, $name);
        $mail->Subject = "Coordinator Acknowledgement";
        $mail->msgHTML($body);
        if($mail->send())
            header("Location: coList.php?msg=AD");
        else
            header("Location: coList.php?msg=AD&mail=failed");
    } else
        header("Location: coList.php?msg=exist");

}
// Coordinator Edit
else if (isset($_POST['action']) && $_POST['action'] == "EDIT") {
    $name = $_POST['name'];
    $dep  = $_POST['dep'];
    $eve  = $_POST['eve'];
    $pos  = $_POST['pos'];

    mysqli_query($conn, "UPDATE coordinator SET NAME='$name', DEPARTMENT='$dep', POSITION='$pos', EVENT='$eve' WHERE ROLLNO='$roll'");
    header("Location: coList.php?msg=ED");
}
// Delete Coordinator
else if (isset($_POST['action']) && $_POST['action'] == "DELETE") {
    mysqli_query($conn, "DELETE FROM coordinator WHERE ROLLNO='$roll'");
    header("Location: coList.php?msg=DD");
}
