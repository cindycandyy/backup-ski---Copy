<?php
session_start();
$nik = isset($_SESSION['nik'])?$_SESSION['nik']:'';
if($nik!=''){
	$page = isset($_GET['p'])?$_GET['p']:'';
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="icon" href="img/favicon.png">
    <title>Penilaian Karyawan</title>
    <link rel="canonical" href="https://getbootstrap.com/docs/4.0/examples/dashboard/">
    <!-- Bootstrap core CSS -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" id="bootstrap-css">
	<link rel="stylesheet" href="lib/css/font-awesome.min.css" id="bootstrap-css">
    <!-- Custom styles for this template -->
    <link href="lib/css/style.css" rel="stylesheet">
	<link href="lib/css/style.css" rel="https://cdn.datatables.net/buttons/1.6.2/css/buttons.dataTables.min.css">
   <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
	
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.10.23/css/jquery.dataTables.css">
<script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.10.23/js/jquery.dataTables.js"></script>
  </head>

  <body>
    <nav class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0">
	
      <a class="navbar-brand col-sm-3 col-md-2 mr-0" href="#">PT Petrosida Gresik</a>
      <!--<input class="form-control form-control-dark w-100" type="text" placeholder="Search" aria-label="Search">-->
	  
      <ul class="navbar-nav px-3">
        <li class="nav-item text-nowrap">
          <a class="nav-link" href="logout.php">Keluar</a>
        </li>
      </ul>
    </nav>

    <div class="container-fluid">
      <div class="row">
        <nav id="NavBar" class="col-md-2 d-none d-md-block bg-light sidebar">
          <div class="sidebar-sticky">
              <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link<?php if($page=='') print " active";?>" href="index.php">
                  <span data-feather="home"></span>
                  Dashboard <span class="sr-only">(current)</span>
                </a>
              </li>
			  
              <?php 
			    if($_SESSION['akses']=='user'){
			  ?>
			  <li class="nav-item">
                <a class="nav-link<?php if($page=='penilaian') print " active";?>" href="index.php?p=penilaian">
                  <span data-feather="file"></span>Penilaian Soft Competency
                </a>
              </li>
			  <li class="nav-item">
                <a class="nav-link<?php if($page=='hardc') print " active";?>" href="index.php?p=hardc">
                  <span data-feather="file"></span>Penilaian Hard Competency</a>
              </li>
			  <li class="nav-item">
                <a class="nav-link<?php if($page=='petunjuknilai_ski') print " active";?>" href="index.php?p=petunjuknilai_ski">
                  <span data-feather="file"></span>Penilaian SKI
                </a>
              </li>
			  <li class="nav-item">
                <a class="nav-link<?php if($page=='petunjukupload_ski') print " active";?>" href="index.php?p=petunjukupload_ski">
                  <span data-feather="file"></span>Upload SKI
                </a>
              </li>
			  <li class="nav-item"><a class="nav-link<?php if($page=='profile') print " active";?>" href="index.php?p=profile">
                  <span data-feather="user"></span>Profile
                </a>
              </li>
			  <?php 
			  }
			  if($_SESSION['akses']=='admin'){
			  ?><!--
              <li class="nav-item">
                <a class="nav-link" href="index.php?p=menu">
                  <span data-feather="copy"></span>    Manage Menu
                </a>
              </li>-->
           <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
              <span>Data</span>
              <a class="d-flex align-items-center text-muted" href="#">
                <span data-feather="plus-circle"></span>
              </a>
            </h6>
            
              <li class="nav-item">
                <a class="nav-link<?php if($page=='pegawai') print " active";?>" href="index.php?p=pegawai">
                  <span data-feather="users"></span>
                  Master Pegawai
                </a>
              </li>
              
              <li class="nav-item">
                <a class="nav-link<?php if($page=='jabatan') print " active";?>" href="index.php?p=jabatan">
                  <span data-feather="link"></span>
                  Jabatan Pegawai
                </a>
              </li>
              
              <li class="nav-item">
                <a class="nav-link<?php if($page=='departemen') print " active";?>" href="index.php?p=departemen">
                  <span data-feather="layers"></span>
                  Departemen
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?php if($page=='menilai') print " active";?>" href="index.php?p=menilai">
                  <span data-feather="list"></span>
                  Menilai Pegawai
                </a>
              </li>
			  
                <li class="nav-item">
                <a class="nav-link<?php if($page=='resetNilai') print " active";?>" href="index.php?p=resetNilai">
                  <span data-feather="refresh-cw"></span>
                  Reset Penilaian
                </a>
              </li>
                <li class="nav-item">
                <a class="nav-link<?php if($page=='setHard') print " active";?>" href="index.php?p=setHard">
                  <span data-feather="refresh-cw"></span>
                  Setting Penilaian Hard
                </a>
              </li>
          <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
              <span>Soft Competency</span>
              <a class="d-flex align-items-center text-muted" href="#">
                <span data-feather="plus-circle"></span>
              </a>
            </h6>
              <li class="nav-item">
                <a class="nav-link<?php if($page=='master_soal') print " active";?>" href="index.php?p=master_soal">
                  <span data-feather="file-text"></span>
                  Manage Soal & Jawaban
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?php if($page=='standard_kkj') print " active";?>" href="index.php?p=standard_kkj">
                  <span data-feather="clipboard"></span>
                 Standard Soft Comp.
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?php if($page=='penilaian_admin') print " active";?>" href="index.php?p=penilaian_admin">
                  <span data-feather="clipboard"></span>
                 Penilaian Selesai
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?php if($page=='prosesNilai1') print " active";?>" href="index.php?p=prosesNilai1">
                  <span data-feather="clipboard"></span>
                  Proses Penilaian
                </a>
              </li>
              <?php 
			  }?>
            </ul>
           <ul class="nav flex-column mb-2">
              <?php
			  if($_SESSION['akses']=='admin'){
			 ?>
			 <li class="nav-item">
                <a class="nav-link<?php if($page=='hasilNilai') print " active";?>" href="index.php?p=hasilNilai">
                  <span data-feather="file-text"></span>
                  Hasil Penilaian
                </a>
              </li>
    		 <?php     
			  }?>
            </ul>
            <ul class="nav flex-column mb-2">
              <?php
			  if($_SESSION['akses']=='admin'){
			 ?>
             <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
              <span>Hard Competency</span>
              <a class="d-flex align-items-center text-muted" href="#">
                <span data-feather="plus-circle"></span>
              </a>
            </h6>
              <li class="nav-item">
                <a class="nav-link<?php if($page=='master_soalhard') print " active";?>" href="index.php?p=master_soalhard">
                  <span data-feather="file-text"></span>
                  Hard Competency
                </a>
              </li>
			 <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
              <span>Sasaran Kinerja Individu (SKI)</span>
              <a class="d-flex align-items-center text-muted" href="#">
                <span data-feather="plus-circle"></span>
              </a>
            </h6>
            <li class="nav-item">
                <a class="nav-link<?php if($page=='master_soal_ski') print " active";?>" href="index.php?p=master_soal_ski">
                  <span data-feather="clipboard"></span>
                  Manage Soal & Jawaban
                </a>
              </li>
            <li class="nav-item">
                <a class="nav-link<?php if($page=='standard_ski') print " active";?>" href="index.php?p=standard_ski">
                  <span data-feather="clipboard"></span>
                  Standard SKI
                </a>
              </li>
              
            <li class="nav-item">
                <a class="nav-link<?php if($page=='penilaian_admin_ski') print " active";?>" href="index.php?p=penilaian_admin_ski">
                  <span data-feather="clipboard"></span>
                  Upload Kewajiban SKI
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?php if($page=='prosesNilai1_ski') print " active";?>" href="index.php?p=prosesNilai1_ski">
                  <span data-feather="clipboard"></span>
                  Proses Penilaian SKI
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?php if($page=='hasilNilai_ski') print " active";?>" href="index.php?p=hasilNilai_ski">
                  <span data-feather="file-text"></span>
                  Hasil Penilaian SKI
                </a>
              </li>
             <?php     
			  }?>
            </ul>
			 <?php
			  if($_SESSION['akses']=='admin'){
			 ?>
			<ul class="nav flex-column mb-2">
             
             <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
              <span>Laporan Penilaian Soft,Hard & SKI</span>
              <a class="d-flex align-items-center text-muted" href="#">
                <span data-feather="plus-circle"></span>
              </a>
            </h6>
            <li class="nav-item">
                <a class="nav-link<?php if($page=='hasilNilai_kkjski') print " active";?>" href="index.php?p=hasilNilai_kkjski">
                  <span data-feather="clipboard"></span>
                  Hasil Penilaian Akhir
                </a>
              </li>
            </ul>
			 <?php     
			  }
			  ?>
          </div>
        </nav>
        <main role="main" id="konten" class="col-md-9 ml-sm-auto col-lg-10 pt-3 px-4">
		<?php
	//	$page = isset($_GET['p'])?$_GET['p']:'';
		if($page){
			@include_once($page.".php");
		}else{
		?>
          <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
            <h1 class="h2">Selamat datang</h1>
          </div>		  
		<table><tr><td>
		<div class="row">
		<div class="col-sm-2">
		<div class="card" style="width:250px;box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
			<?php
			//$filename = BASE_DIR."images/a/test.jpg";
			if(file_exists("employee/".$_SESSION['nik'].".png")==1){
				?>
			  <img class="card-img-top rounded-circle" src="employee/<?php print $_SESSION['nik'].".png";?>" alt="Card image">
			<?php
			}else{
				print '<img class="card-img-top rounded-circle" src="img/user.png" alt="Card image">';
			}
			?>
			<div class="card-body">
				<h5 class="card-title"><?php print $_SESSION['nama'];?></h5>
				<p class="card-text">NIK : <?php print $_SESSION['nik'];?></br>Departemen <?php print $_SESSION['depart'];?></p>
			  </div>
			</div>
		</div>
		<div class="col-sm-1"></div>
		<div class="col-sm-9">
			<div class='card text-white bg-success' style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
			<div class='card-header'>
			<span style='font-weight:bold;'>HARAP DIBACA SEBELUM MELAKUKAN PENILAIAN</span></div>
			<div class='body' style='padding:10px;'>
			<ol>
				<li>Seluruh karyawan akan dilakukan Penilaian Akhir Kinerja (PAK).</li>
				<li>Sebelum dilakukan penilaian, pastikan Saudara telah upload evidence Target Kinerja pada Sasaran Kinerja Individu (SKI)</li>
				<li>Karyawan yang memiliki staf dibawah jajarannya, wajib untuk melakukan penilaian</li>
				<li>Penilaian yang dilakukan meliputi Soft Competency, Hard Competency dan Penilaian Sasaran Kinerja Individu (SKI) yang berlaku</li>
				<li>Perlu ketahui, hasil penilaian yang dilakukan merupakan bagian dari penerapan Penilaian Akhir Kinerja (PAK) dan evaluasi kompetensi yang bersangkutan</li>
				<li>Hasil penilaian yang dilakukan kemudian digunakan sebagai dasar pengembangan kompentensi karyawan yang bersangkutan</li>
				<li>Karyawan yang Saudara nilai juga dinilai oleh penilai lainnya</li>
				<li>Hasil penilaian Saudara akan diproses oleh sistem sehingga kerahasiaan hasil penilaian Saudara terjamin, untuk itu dimohon Saudara melakukan penilaian dengan jujur dan objektif</li>
			<li>Informasi lebih lanjut tentang sistem penilaian dapat menghubungi Bagian Sumber Daya Manusia, Departemen Sumber Daya Manusia & Umum, ext 135</li>
			</ol>
			</div>
			</div>
		</div>
		</div><!--end row-->
        <?php
		}
		?>
		</main>
      </div>
    </div>

    <!-- Bootstrap core JavaScript
    ================================================== -->
    <!-- Placed at the end of the document so the pages load faster -->
   <script>window.jQuery || document.write('<script src="https://getbootstrap.com/docs/4.0/assets/js/vendor/popper.min.js"><\/script>')</script>
   <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.0/js/bootstrap.min.js"></script>

    <!-- Icons -->
    <script src="https://unpkg.com/feather-icons/dist/feather.min.js"></script>
    <script>
      feather.replace();
	  $(document).ready(function(){
		   $(document).bind("contextmenu",function(e){
			  return false;
		   });
		});
    </script>

 
  </body>
</html>
<?php
}else{
	header("location:login.php");
}
?>