<?php
session_start();
if(isset($_SESSION['nik'])==''){
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link
      href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css"
      rel="stylesheet"
    />
    <script src="//code.jquery.com/jquery-1.11.1.min.js"></script>
	
    <link rel="icon" href="img/icon.png" sizes="180x180">
    <link rel="stylesheet" href="img/styles.css" />
    <title>Penilaian Akhir Karyawan</title>
  </head>
  <body>
    <!-- Container -->
    <div class="container" id="container">
      <!-- Row -->
      <div class="row">
        <!-- Sign Up -->
        <div class="col align-center flex-col sign-up">
          
        </div>
        <!-- End Sign Up -->
        <!-- Sign In -->
        <div class="col align-center flex-col sign-in">
          <div class="form-wrapper align-center">
            <div class="form sign-in">
              <div class="input-group">
                <i class="bx bxs-user"></i>
                <input autofocus=true id="nik" name="nik" type="text" placeholder="Nomor NIK Pegawai" required />
              </div>
              <div class="input-group">
                <i class="bx bxs-lock-alt"></i>
                <input id="sandi" name="sandi" type="password" placeholder="Kata Sandi" required />
              </div>
              <button id="logins" class='btn btn-success' onClick="login();">Masuk</button>
              <p>
                <!--<b>Forgot password?</b>-->
              </p>
              <!--<p>
                <span> Don't have an account? </span>
                <b id="sign-up">Sign up here</b>
              </p>-->
            </div>
          </div>

          <div class="form-wrapper">
            <div class="social-list align-center sign-in">
              2021 &copy; PT. Petrosida Gresik<!--<div class="align-center facebook-bg">
                <i class="bx bxl-facebook"></i>
              </div>
              <div class="align-center google-bg">
                <i class="bx bxl-google"></i>
              </div>
              <div class="align-center twitter-bg">
                <i class="bx bxl-twitter"></i>
              </div>
              <div class="align-center insta-bg">
                <i class="bx bxl-instagram-alt"></i>
              </div>-->
            </div>
          </div>
        </div>
        <!-- End Sign In -->
      </div>
      <!-- End Row -->
      <!-- Content Section -->
      <div class="row content-row">
        <!-- Sign In Content -->
        <div class="col align-items flex-col">
          <div class="text sign-in">
            <img src='img/sidakerja.png' width='80%'/>
            <h2>Penilaian Akhir Karyawan</h2>
            <p>
              Aplikasi Penilaian Akhir Kinerja (PAK) karyawan, penilaian meliputi <i>Soft Competency, Hard Competency dan Penilaian Sasaran Kinerja Individu (SKI)</i>.
            </p>
          </div>
          <div class="img sign-in">
            <img src="img/bg1.svg" alt="" />
          </div>
        </div>
      </div>
    </div>
    <!-- End Container -->

    <!-- Script -->
    <script src="lib/index.js"></script>
    <script>
	var input = document.getElementById("sandi");
    input.addEventListener("keyup", function(event) {
      if (event.keyCode === 13) {
        event.preventDefault();
        document.getElementById("logins").click();
      }
    });
        function login(){
        	$.ajax({
        		data:$(":input").serializeArray(),
        		url:"confirm_login.php",
        		cache:false,
        		type:'POST',
        		beforeSend:function(){
        			$(".social-list").html("Proses validasi login..");
        		},
        		success:function(data){
        			console.log(data);
        			if(data==='oke'){
        				location.href='index.php';
        			}else{
        				alert('Gagal Login');
        				document.getElementById("sandi").value="";
        				document.getElementById("nik").value="";
        				document.getElementById("nik").focus();
        			$(".social-list").html("2021 &copy; PT. Petrosida Gresik");
        			}
        		}
        	});
        }
</script>

  </body>
</html>
<?php
}else{
	header("location:index.php");
}
?>