
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="initial-scale=1.0, user-scalable=no" />
  <meta charset="UTF-8">
  <title>TouchPDF</title>
  <link href="lib/viewpdf/jquery.touchPDF.css" rel="stylesheet" media="screen" />
	<style>
		body , html{
			background-color: #404040;
			height: 100%;
			padding: 0;
			margin: 0;
		}
	</style>
</head>
<body>

<div id="myPDF" style="height: 95%; width: 95%; margin: auto;"></div>


<script type="text/javascript" src="lib/viewpdf/pdf.compatibility.js"></script>
<script type="text/javascript" src="lib/viewpdf/pdf.js"></script>
<script type="text/javascript" src="lib/viewpdf/jquery.min.js"></script>
<script type="text/javascript" src="lib/viewpdf/jquery.touchSwipe.js"></script>
<script type="text/javascript" src="lib/viewpdf/jquery.touchPDF.js"></script>
<script type="text/javascript" src="lib/viewpdf/jquery.panzoom.js"></script>
<script type="text/javascript" src="lib/viewpdf/jquery.mousewheel.js"></script>

<script type="text/javascript">
	<?php 
	$pdf = isset($_POST['pdf'])?$_POST['pdf']:'';
	?>
	$(function() {
		var data = "<?php print base64_decode($pdf);?>"
		$("#myPDF").pdf( {
			source: data,
			pdfScale:1,
			quality:2,loadingHTML:"Sedang memuat data..."
		} );
	});

</script>
</body>
</html>
