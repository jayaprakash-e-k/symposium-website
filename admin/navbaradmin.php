<?php 
session_start();
include "../sympDetail.php";
?>
<ul>
    <li class="list home" id="home">
        <a href="admin.php">
            <span class="icon"><i class="fa-solid fa-sm fa-house"></i></span>
            <span class="text">HOME</span>
        </a>
    </li>
    <li class="list symposium-info">
        <a href="symposiumInfo.php">
            <span class="icon"><i class="fa-solid fa-sm fa-pen-to-square"></i></span>
            <span class="text">SYMPOSIUM INFO</span>
        </a>
    </li>
    <li class="list co">
        <a href="coList.php">
            <span class="icon"><i class="fa-solid fa-sm fa-users-gear"></i></span>
            <span class="text" style="font-size: 12px;">COORDINATOR</span>
        </a>
    </li>
    <li class="list students">
        <a href="userList.php">
            <span class="icon"><i class="fa-solid fa-sm fa-users"></i></span>
            <span class="text">STUDENTS</span>
        </a>
    </li>
    <?php if($modeOfRegistration == 'ONSPOT'){ ?>
    <li class="list payment">
        <a href="paymentList.php">
            <span class="icon"><i class="fa-solid fa-sm fa-credit-card"></i></span>
            <span class="text">PAYMENT</span>
        </a>
    </li>
    <?php } ?>
    <li class="list eventList">
        <a href="events.php">
            <span class="icon"><i class="fa-solid fa-sm fa-calendar-check"></i></span>
            <span class="text">EVENT</span>
        </a>
    </li>
    <li class="list download">
        <a href="downloadFileIF.php">
            <span class="icon"><i class="fa-solid fa-sm fa-download"></i></span>
            <span class="text">DOWNLOAD</span>
        </a>
    </li>
    <li class="list prize">
        <a href="prizeSelect.php">
            <span class="icon"><i class="fa-solid fa-sm fa-award"></i></span>
            <span class="text">PRIZE</span>
        </a>
    </li>
    <li class="list feedback">
        <a href="feedbackCoWin.php">
            <span class="icon"><i class="fa-solid fa-sm fa-comment"></i></span>
            <span class="text">FEEDBACK</span>
        </a>
    </li>
    <li class="list about">
        <a href="aboutEdit.php">
            <span class="icon"><i class="fa-solid fa-sm fa-info"></i></span>
            <span class="text">ABOUT</span>
        </a>
    </li>
    <li class="list gallery">
        <a href="galleryEdit.php">
            <span class="icon"><i class="fa-solid fa-image"></i></span>
            <span class="text">GALLERY EDIT</span>
        </a>
    </li>
    <li class="list logout">
        <a href="../logout.php">
            <span class="icon"><i class="fa-solid fa-sm fa-right-from-bracket"></i></span>
            <span class="text">LOGOUT</span>
        </a>
    </li>
    <div class="indicator"></div>
</ul>