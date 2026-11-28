<?php
session_start();
include "config.php";
include "sympDetail.php";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $sympName;?> - Gallery</title>
    <link rel="icon" href="img/logo/title_logo.png">
    <link rel="stylesheet" href="css/style.css?<?php echo time(); ?>">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://kit.fontawesome.com/d66f5928de.js" crossorigin="anonymous"></script>
</head>
<body>

    <div class="logo-img" style="margin-top: 90px;">
        <img src="img/logo/logo.png" alt="College logo">
        <img src="img/logo/naac.png" alt="NAAC logo">
    </div>
    
    <h1 style="margin-top: 80px;"><a href="https://erode-sengunthar.ac.in/">ERODE SENGUNTHAR<br><span>ENGINEERING COLLEGE </span> <br>
            <h3>(An Autonomous Institution)</h3>
        </a></h1>

    <div class="tabcontent" id="gallery">
    <br><br><br>
    <h3>OUR GALLERY</h3>
    <section class="photo-gallery">
        <?php
            $files = glob("img/gallery/*.*");
            for ($i = 0; $i < count($files); $i++) {
                $image = $files[$i];
                echo '<img src="' . $image . '" alt="Gallery image" class="img">';
            }
        ?>
    </section>
    
    <div id="modal">
        <img src="" alt="Gallery Image">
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
        images.forEach((img, i) => {
            img.addEventListener('click', () => {
                modal.style.display = 'flex';
                modalImg.src = img.src;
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
            }
        });
        right.addEventListener('click', () => {
            index++;
            if(index > images.length - 1){
                index = 0;
            }
            if(index <= images.length - 1){
                modalImg.src = images[index].src;
            }
        });
        close.addEventListener('click', () => {
            modal.style.display = 'none';
        });
    </script>
</div>
</body>
</html>
