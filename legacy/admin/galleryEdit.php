<?php
session_start();
include "../config.php";
include "../autologout.php";
include "../sympDetail.php";

if (isset($_SESSION['EMAIL']) && isset($_SESSION['NAME']) && isset($_SESSION['privilage']) && $_SESSION['privilage'] == "admin") {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery Edit - Admin</title>
    <link rel="icon" href="../img/logo/title_logo.png">
    <link rel="stylesheet" href="../css/style.css?<?php echo time(); ?>">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://kit.fontawesome.com/d66f5928de.js" crossorigin="anonymous"></script>
</head>
<body class="admin-panel">

    <div class="navigation-admin"></div>

    <div class="wrapper">

        <?php 
        if(isset($_GET['msg']) && $_GET['msg'] == "notSupport"){
            echo "<span id='errMsg'>Please select a valid image.</span>";
        }
        if(isset($_GET['msg']) && $_GET['msg'] == "uploaded"){
            echo "<span id='sucMsg'>Image uploaded successfully.</span>";
        }
        if(isset($_GET['msg']) && $_GET['msg'] == "cannotUpload"){
            echo "<span id='errMsg'>Can't upload image. Please try again.</span>";
        }
        if(isset($_GET['msg']) && $_GET['msg'] == "deleted"){
            echo "<span id='sucMsg'>Image deleted successfully.</span>";
        }
        if(isset($_GET['msg']) && $_GET['msg'] == "cannotDelete"){
            echo "<span id='errMsg'>Can't delete image. Please try again later.</span>";
        }
        ?>

        <div class="logo-img" style="margin-top: 90px;">
            <img src="../img/logo/logo.png" alt="College logo">
            <img src="../img/logo/naac.png" alt="NAAC logo">
        </div>

        <h1 style="margin-top: 80px;">
            <a href="https://erode-sengunthar.ac.in/">ERODE SENGUNTHAR<br><span>ENGINEERING COLLEGE </span> <br>
                <h3>(An Autonomous Institution)</h3>
            </a>
        </h1><br>
        <h2 class="logo"><?php echo $sympName." <span>".$sympYear ?></span></h2><br>

        <h3>GALLERY EDIT</h3>
        <br><br><br>

        <form action="uploadGalleryImage.php" method="post" enctype="multipart/form-data" class="form-img">
            <input type="file" name="img" id="img-up" accept=".png, .jpg, .jpeg" required><br>
            
            <input type="radio" name="folder" value="../img/gallery/" id="f-g" required>
            <label for="f-g">EVENTS</label><br>
            
            <input type="radio" name="folder" value="../img/winners/" id="f-p">
            <label for="f-p">PRIZE</label><br>
            
            <button type="submit" name="save-btn" value="save">SAVE</button>
        </form>

        <br><br>
        <h3>EVENTS PHOTO PREVIEW</h3>
        <section class="photo-gallery">
            <?php
                $files = glob("../img/gallery/*.*");
                for ($i = 0; $i < count($files); $i++) {
                    $image = $files[$i];
                    echo '<img src="' . $image . '" alt="Gallery image" class="img" data-name="../img/gallery/'.basename($image).'">';
                }
            ?>
        </section>
        <br><br>
        <h3>PRICE PHOTO PREVIEW</h3>
        <section class="photo-gallery">
            <?php
                $files = glob("../img/winners/*.*");
                for ($i = 0; $i < count($files); $i++) {
                    $image = $files[$i];
                    echo '<img src="'.$image.'" alt="Winners image" class="img" data-name="../img/winners/'.basename($image).'">';
                }?>
        </section>
        <br><br>
    </div>
   
    <div id="modal">
        <img src="" alt="Gallery Image">
        <form action="uploadGalleryImage.php" method="post">
            <input type="hidden" name="file-name" value="" id="img-name">
            <button type="submit" name="save-btn" value="delete" class="delete"><i class="fa-solid fa-trash-can"></i></button>
        </form>
        <span id="left"><i class="fa fa-angle-left" aria-hidden="true"></i></span>
        <span id="right"><i class="fa fa-angle-right" aria-hidden="true"></i></span>
        <span id="close"><i class="fa fa-close" aria-hidden="true"></i></span>
    </div>
    <script>
        
        let images = document.querySelectorAll('.photo-gallery img');
        let modal = document.querySelector('#modal');
        let modalImg = document.querySelector('#modal img');
        let left = document.querySelector('#left');
        let right = document.querySelector('#right');
        let close = document.querySelector('#close');
        let index = 0;
        let input = document.getElementById("img-name");
        images.forEach((img, i) => {
            img.addEventListener('click', () => {
                modal.style.display = 'flex';
                modalImg.src = img.src;
                input.value = img.dataset.name;
                index = i;
            });
        });
        left.addEventListener('click', () => {
            index--;
            if(index < 0){
                index = images.length - 1;
            }
            if(index > 0){
                modalImg.src = images[index].src;
                input.value = images[index].dataset.name;
            }
        });
        right.addEventListener('click', () => {
            index++;
            if(index > images.length - 1){
                index = 0;
            }
            if(index <= images.length - 1){
                modalImg.src = images[index].src;
                input.value = images[index].dataset.name;
            }
        });
        close.addEventListener('click', () => {
            modal.style.display = 'none';
        });

        $(document).ready(function() {
            $(".navigation-admin").load("navbaradmin.php");
            window.setTimeout(function() {
                $(".navigation-admin > ul > li.gallery").addClass("active");
            }, 700);
        });
    </script>
</body>
</html>
<?php 
} else {
    session_unset();
    session_destroy();
    header("Location:../index.php?msg=ReLogin");
    exit();
}
?>