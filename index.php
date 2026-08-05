<?php
session_start();
$nik = isset($_SESSION['nik'])?$_SESSION['nik']:'';
if($nik!=''){
	$page = isset($_GET['p'])?$_GET['p']:'';
	if(file_exists("employee/".$_SESSION['nik'].".png")==1){
		$gambar = "employee/$_SESSION[nik].png";
	}else{
		$gambar = "img/user.png";
	}

?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<title>Penilaian Akhir Karyawan</title>
	<meta content='width=device-width, initial-scale=1.0, shrink-to-fit=no' name='viewport' />
	<link rel="icon" href="img/icon.png" type="image/x-icon"/>
	
	<script src="assets/js/core/jquery.3.2.1.min.js"></script>
	<!-- Fonts and icons -->
	<script src="assets/js/plugin/webfont/webfont.min.js"></script>
	<script>
		WebFont.load({
			google: {"families":["Lato:300,400,700,900"]},
			custom: {"families":["Flaticon", "Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"], urls: ['assets/css/fonts.min.css']},
			active: function() {
				sessionStorage.fonts = true;
			}
		});
	</script>

	<!-- CSS Files -->
	<link rel="stylesheet" href="assets/css/bootstrap.min.css">
	<link rel="stylesheet" href="assets/css/atlantis.min.css">

	<!-- CSS Just for demo purpose, don't include it in your project -->
	<link rel="stylesheet" href="assets/css/demo.css">
</head>
<body>
	<div class="wrapper">
		<div class="main-header">
			<!-- Logo Header -->
			<div class="logo-header" data-background-color="blue">
				
				<a href="index.html" class="logo">
					<img width="170px" src="img/sidakerja.png" alt="navbar brand" class="navbar-brand"><span class='text-white strong'></span>
				</a>
				<button class="navbar-toggler sidenav-toggler ml-auto" type="button" data-toggle="collapse" data-target="collapse" aria-expanded="false" aria-label="Toggle navigation">
					<span class="navbar-toggler-icon">
						<i class="icon-menu"></i>
					</span>
				</button>
				<button class="topbar-toggler more"><i class="icon-options-vertical"></i></button>
				<div class="nav-toggle">
					<button class="btn btn-toggle toggle-sidebar">
						<i class="icon-menu"></i>
					</button>
				</div>
			</div>
			<!-- End Logo Header -->

			<!-- Navbar Header -->
			<nav class="navbar navbar-header navbar-expand-lg" data-background-color="blue2">
				
				<div class="container-fluid">
			<!--		<div class="collapse" id="search-nav">
						<form class="navbar-left navbar-form nav-search mr-md-3">
							<div class="input-group">
								<div class="input-group-prepend">
									<button type="submit" class="btn btn-search pr-1">
										<i class="fa fa-search search-icon"></i>
									</button>
								</div>
								<input type="text" placeholder="Search ..." class="form-control">
							</div>
						</form>
					</div>-->
					<ul class="navbar-nav topbar-nav ml-md-auto align-items-center">
						<!--<li class="nav-item toggle-nav-search hidden-caret">
							<a class="nav-link" data-toggle="collapse" href="#search-nav" role="button" aria-expanded="false" aria-controls="search-nav">
								<i class="fa fa-search"></i>
							</a>
						</li>-->
						<!--notifikasi-->
						<li class="nav-item dropdown hidden-caret">
							<a class="nav-link dropdown-toggle" href="#" id="notifDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
								<!--<i class="fa fa-bell"></i>
								<span class="notification">2</span>-->
							</a>
							<ul class="dropdown-menu notif-box animated fadeIn" aria-labelledby="notifDropdown">
							
								<li>
									<!--<div class="notif-scroll scrollbar-outer">
										<div class="notif-center">
											<a href="#">
												<div class="notif-icon notif-primary"> <i class="fa fa-user-plus"></i> </div>
												<div class="notif-content">
													<span class="block">
														New user registered
													</span>
													<span class="time">5 minutes ago</span> 
												</div>
											</a>
											<a href="#">
												<div class="notif-icon notif-success"> <i class="fa fa-comment"></i></div>
												<div class="notif-content">
													<span class="block">
														Rahmad commented on Admin
													</span>
													<span class="time">12 minutes ago</span> 
												</div>
											</a>
											
										</div>
									</div>-->
								</li>
							</ul>
						</li>
						
						<li class="nav-item dropdown hidden-caret">
							<a class="dropdown-toggle profile-pic" data-toggle="dropdown" href="#" aria-expanded="false">
								<div class="avatar-sm">
									<img src="<?php print $gambar;?>" alt="..." class="avatar-img bg-light rounded-circle">
								</div>
							</a>
							<ul class="dropdown-menu dropdown-user animated fadeIn">
								<div class="dropdown-user-scroll scrollbar-outer">
									<li>
										<div class="user-box">
											<div class="avatar-lg"><img src="<?php print $gambar;?>" alt="image profile" class="avatar-img bg-light rounded-circle"></div>
											<div class="u-text">
												<h4><?php print isset($_SESSION['nama'])?$_SESSION['nama']:'';?></h4>
												<p class="text-muted"><?php print isset($_SESSION['nik'])?$_SESSION['nik']:'';?></p>
												<p class="text-muted"><?php print isset($_SESSION['depart'])?$_SESSION['depart']:'';?></p>
												
											</div>
										</div>
									</li>
									<li>
									
										<div class="dropdown-divider"></div>
										<a class="dropdown-item" href="index.php?p=profile">Account Setting</a>
										<div class="dropdown-divider"></div>
										<a class="dropdown-item" href="logout.php">Logout</a>
									</li>
								</div>
							</ul>
						</li>
					</ul>
				</div>
			</nav>
			<!-- End Navbar -->
		</div>

		<!-- Sidebar -->
		<div class="sidebar sidebar-style-2">			
			<div class="sidebar-wrapper scrollbar scrollbar-inner">
				<div class="sidebar-content">
					<ul class="nav nav-primary">
						<li class="nav-item <?php if($page=='') print " active";?>">
							<a href="index.php" aria-expanded="false">
								<i class="fas fa-home"></i><p class='text-dark strong'>Dashboard</p>
							</a>
						</li><?php
						$akces = isset($_SESSION['akses'])?$_SESSION['akses']:'';
							if($akces=='ver'){
						?>
						<li class="nav-item <?php if($page=='app_ski_sdm') print " active";?>">
							<a href="index.php?p=app_ski_sdm">
								<i class="fas <?php if($page=='app_ski_sdm'){print 'fa-folder-open';}else{print 'fa-folder';}?>"></i><p class='text-dark strong'>Aprove SKI</p>
							</a>
						</li>
						<!-- <li class="nav-item <?php if($page=='verifikasi_ski') print " active";?>">
							<a href="index.php?p=verifikasi_ski">
								<i class="fas <?php if($page=='verifikasi_ski'){print 'fa-folder-open';}else{print 'fa-folder';}?>"></i><p class='text-dark strong'>Verifikasi SKI</p>
							</a>
						</li> -->
						
						<?php
							}
							if($akces=='user'){
						?>
						<li class="nav-item <?php if($page=='penilaian') print " active";?>">
							<a href="index.php?p=penilaian">
								<i class="fas <?php if($page=='penilaian'){print 'fa-folder-open';}else{print 'fa-folder';}?>"></i><p class='text-dark strong'>Penilaian Soft Comp.</p>
							</a>
						</li>
						<li class="nav-item <?php if($page=='penilaianHard') print " active";?>">
							<a href="index.php?p=penilaianHard">
								<i class="fas <?php if($page=='penilaianHard'){print 'fa-folder-open';}else{print 'fa-folder';}?>"></i><p class='text-dark strong'>Penilaian Hard Comp.</p>
							</a>
						</li>
						<li class="nav-item <?php if($page=='petunjuknilai_ski') print " active";?>">
							<a href="index.php?p=petunjuknilai_ski">
								<i class="fas <?php if($page=='petunjuknilai_ski'){print 'fa-folder-open';}else{print 'fa-folder';}?>"></i><p class='text-dark strong'>Penilaian SKI</p>
							</a>
						</li>
						<li class='nav-item'><a><p class='text-dark strong'>Individu</p></a></li>
						<li class="nav-item <?php if($page=='soal_ski_create'||$page=='petunjukupload_ski') print " active";?>">
						    <a data-toggle="collapse" href="#ski">
								<i class="fas fa-paste"></i>
								<p>SKI</p>
								<span class="caret"></span>
							</a>
							<div class="collapse" id="ski">
								<ul class="nav nav-collapse">
        							<li>
            							<a href="index.php?p=soal_ski_create">
            								<i class="fas <?php if($page=='soal_ski_create'){print 'fa-folder-open';}else{print 'fa-folder';}?>"></i><p class='text-dark strong'>Soal SKI</p>
            							</a>
            						</li>
        							<li>
        							    <a href="index.php?p=petunjukupload_ski">
            								<i class="fas <?php if($page=='petunjukupload_ski'){print 'fa-folder-open';}else{print 'fa-folder';}?>"></i><p class='text-dark strong'>Upload SKI</p>
            							</a>
        							</li>
							    </ul>
							</div>
						</li>
						<li class="nav-item <?php if($page=='ski_karyawan') print " active";?>">
							<a href="index.php?p=ski_karyawan">
								<i class="fas <?php if($page=='ski_karyawan'){print 'fa-folder-open';}else{print 'fa-folder';}?>"></i><p class='text-dark strong'>SKI Karyawan</p>
							</a>
						</li>
						<li class="nav-item <?php if($page=='raportus') print " active";?>">
							<a href="index.php?p=raportus">
								<i class="fas fa-newspaper"></i><p class='text-dark strong'>Raport</p>
							</a>
						</li>
						<?php 
						if($_SESSION['jabatan']=='Manager' || $_SESSION['jabatan']=='Direktur'){?>
							<li class="nav-item <?php if($page=='app_ski') print " active";?>">
								<a href="index.php?p=app_ski">
									<i class="fas fa-check-square"></i><p class='text-dark strong'>Approve Target SKI</p>
								</a>
							</li>
							<li class="nav-item <?php if($page=='verifikasi_ski') print " active";?>">
								<a href="index.php?p=verifikasi_ski">
									<i class="fas <?php if($page=='verifikasi_ski'){print 'fa-folder-open';}else{print 'fa-folder';}?>"></i><p class='text-dark strong'>Verifikasi Nilai SKI</p>
								</a>
							</li>
						<?php
						}
						?>
						<?php
							}
						if($akces=='admin'){
						?>
						<li class="nav-item">
							<a data-toggle="collapse" href="#base">
								<i class="fas fa-cog"></i>
								<p>Master Data</p>
								<span class="caret"></span>
							</a>
							<div class="collapse" id="base">
								<ul class="nav nav-collapse">
									<li>
										<a href='index.php?p=pegawai'>
											<span class="sub-item">Pegawai</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=jabatan">
											<span class="sub-item">Jabatan</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=departemen">
											<span class="sub-item">Departemen</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=menilai">
											<span class="sub-item">Menilai Pegawai</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=menilai_ski">
											<span class="sub-item">Menilai SKI</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=resetNilai">
											<span class="sub-item">Reset Penilaian</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=setHard">
											<span class="sub-item">Setting Hard Comp.</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=setting">
											<span class="sub-item">Setting</span>
										</a>
									</li>
								</ul>
							</div>
						</li>
						<li class="nav-item">
							<a data-toggle="collapse" href="#sidebarLayouts">
								<i class="fas fa-folder-open"></i>
								<p>Soft Competency</p>
								<span class="caret"></span>
							</a>
							<div class="collapse" id="sidebarLayouts">
								<ul class="nav nav-collapse">
									<li>
										<a href="index.php?p=master_soal">
											<span class="sub-item">Manage Soal & Jawaban</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=standard_kkj">
											<span class="sub-item">Standar KKJ</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=penilaian_admin">
											<span class="sub-item">Penilaian Selesai</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=prosesNilai1">
											<span class="sub-item">Proses Penilaian</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=hasilNilai">
											<span class="sub-item">Hasil Penilaian</span>
										</a>
									</li>
								</ul>
							</div>
						</li>
						<li class="nav-item">
							<a data-toggle="collapse" href="#forms">
								<i class="fas fa-folder-open"></i>
								<p>Hard Competency</p>
								<span class="caret"></span>
							</a>
							<!--<div class="collapse" id="forms">
								<ul class="nav nav-collapse">
									<li>
										<a href="index.php?p=master_soalhard">
											<span class="sub-item">Hard Competency</span>
										</a>
									</li>
								</ul>
							</div>-->
								<div class="collapse" id="forms">
								<ul class="nav nav-collapse">
									<li>
										<a href="index.php?p=master_soalhard">
											<span class="sub-item">Manage Soal & Jawaban Hard</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=penilaian_adminHard">
											<span class="sub-item">Penilaian Hard Selesai</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=prosesNilai1Hard">
											<span class="sub-item">Proses Penilaian Hard</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=hasilNilaiHard">
											<span class="sub-item">Hasil Penilaian Hard</span>
										</a>
									</li>
								</ul>
							</div>
						</li>
						<li class="nav-item">
							<a data-toggle="collapse" href="#tables">
								<i class="fas fa-folder-open"></i>
								<p>Sasaran Kinerja Individu</p>
								<span class="caret"></span>
							</a>
							<div class="collapse" id="tables">
								<ul class="nav nav-collapse">
									<li>
										<a href="index.php?p=master_soal_ski">
											<span class="sub-item">Manage Soal & Jawaban</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=standard_ski">
											<span class="sub-item">Standard SKI</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=penilaian_admin_ski">
											<span class="sub-item">Upload Kewajiban SKI</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=upload_kewajibanadmin">
											<span class="sub-item">Kewajiban SKI</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=penilaian_adminski">
											<span class="sub-item">Penilaian Selesai</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=prosesNilai1_ski">
											<span class="sub-item">Proses Penilaian SKI</span>
										</a>
									</li>
									<li>
										<a href="index.php?p=hasilNilai_ski">
											<span class="sub-item">Hasil Penilaian SKI</span>
										</a>
									</li>
								</ul>
							</div>
						</li>
						<li class="nav-item">
							<a data-toggle="collapse" href="#tablese">
								<i class="fas fa-folder-open"></i>
								<p>Lap. Soft,Hard & SKI</p>
								<span class="caret"></span>
							</a>
							<div class="collapse" id="tablese">
								<ul class="nav nav-collapse">
									<li>
										<a href="index.php?p=hasilNilai_kkjski">
											<span class="sub-item">Hasil Penilaian Akhir</span>
										</a>
									</li><li>
										<a href="index.php?p=raportAdmin">
											<span class="sub-item">Raport Admin</span>
										</a>
									</li>
								</ul>
							</div>
						</li>
						<?php
						}
						?>
					</ul>
							</div>
						</li>
					</ul>
				</div>
		</div>
		<!-- End Sidebar -->

		<div class="main-panel">
			<div class="content">
				<div class="page-inner">
				<?php
				if($page){
				?>
				<div class="row">
				<div class="col-md-12">
				<?php
					@include_once($page.".php");
				?>
				</div></div><!--row-->
				<?php
				}else{
				?>
				<div class="row">
						<div class="col-md-12">
							<div class="card" style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
								<div class='card-header'>
									<span style='font-weight:bold;'>HARAP DIBACA SEBELUM MELAKUKAN PENILAIAN</span></div>
									<div class='body' style='padding:10px;'>
									<ol>
										<!-- <li>Seluruh karyawan akan dilakukan Penilaian Akhir Kinerja (PAK).</li>
										<li>Sebelum dilakukan penilaian, pastikan Saudara telah upload evidence Target Kinerja pada Sasaran Kinerja Individu (SKI)</li>
										<li>Karyawan yang memiliki staf dibawah jajarannya, wajib untuk melakukan penilaian</li>
										<li>Penilaian yang dilakukan meliputi Soft Competency, Hard Competency dan Penilaian Sasaran Kinerja Individu (SKI) yang berlaku</li>
										<li>Perlu ketahui, hasil penilaian yang dilakukan merupakan bagian dari penerapan Penilaian Akhir Kinerja (PAK) dan evaluasi kompetensi yang bersangkutan</li>
										<li>Hasil penilaian yang dilakukan kemudian digunakan sebagai dasar pengembangan kompentensi karyawan yang bersangkutan</li>
										<li>Karyawan yang Saudara nilai juga dinilai oleh penilai lainnya</li>
										<li>Hasil penilaian Saudara akan diproses oleh sistem sehingga kerahasiaan hasil penilaian Saudara terjamin, untuk itu dimohon Saudara melakukan penilaian dengan jujur dan objektif</li>
										<li>Informasi lebih lanjut tentang sistem penilaian dapat menghubungi Bagian Sumber Daya Manusia, Departemen Sumber Daya Manusia & Umum, ext 135</l> -->
										<li>Seluruh karyawan akan dilakukan Penilaian Soft Competency.</li>
										<li>Sistem penilaian Soft Competency menggunakan metode 360 derajat</li>
										<li>Penilaian yang dilakukan meliputi Kompetensi Inti, Kompetensi Peran, dan Kompetensi Pendukung</li>
										<li>Hasil penilaian yang dilakukan kemudian digunakan sebagai dasar pengembangan kompentensi karyawan yang bersangkutan</li>
										<li>Karyawan yang Saudara nilai juga dinilai oleh penilai lainnya</li>
										<li>Hasil penilaian Saudara akan diproses oleh sistem sehingga kerahasiaan hasil penilaian Saudara terjamin, untuk itu dimohon Saudara melakukan penilaian dengan jujur dan objektif</li>
										<li>Informasi lebih lanjut tentang sistem penilaian dapat menghubungi Bagian Sumber Daya Manusia, Departemen Sumber Daya Manusia & Umum, ext 135</l>
									</ol>
									</div>
							</div>
						</div>
					</div>
							<?php
				}//end page
							?>
				</div><!--end content-->
			</div><!--end content-->
			
		</div>	
	</div><!--end template-->
	
	<!--   Core JS Files   -->
	<script src="assets/js/core/popper.min.js"></script>
	<script src="assets/js/core/bootstrap.min.js"></script>

	<!-- jQuery UI -->
	<script src="assets/js/plugin/jquery-ui-1.12.1.custom/jquery-ui.min.js"></script>
	<script src="assets/js/plugin/jquery-ui-touch-punch/jquery.ui.touch-punch.min.js"></script>

	<!-- jQuery Scrollbar -->
	<script src="assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js"></script>

	<!-- Chart JS -->
	<script src="assets/js/plugin/chart.js/chart.min.js"></script>

	<!-- jQuery Sparkline -->
	<script src="assets/js/plugin/jquery.sparkline/jquery.sparkline.min.js"></script>

	<!-- Chart Circle -->
	<script src="assets/js/plugin/chart-circle/circles.min.js"></script>

	<!-- Datatables -->
	<script src="assets/js/plugin/datatables/datatables.min.js"></script>

	<!-- Bootstrap Notify -->
	<script src="assets/js/plugin/bootstrap-notify/bootstrap-notify.min.js"></script>

	<!-- jQuery Vector Maps -->
	<script src="assets/js/plugin/jqvmap/jquery.vmap.min.js"></script>
	<script src="assets/js/plugin/jqvmap/maps/jquery.vmap.world.js"></script>

	<!-- Sweet Alert -->
	<script src="assets/js/plugin/sweetalert/sweetalert.min.js"></script>

	<!-- Atlantis JS -->
	<script src="assets/js/atlantis.min.js"></script>

	<!-- Atlantis DEMO methods, don't include it in your project! -->
	<script src="assets/js/setting-demo.js"></script>
	<script>
	$(function() {
            $(this).bind("contextmenu", function(e) {
                e.preventDefault();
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