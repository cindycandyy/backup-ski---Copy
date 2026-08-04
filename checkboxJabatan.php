<?php
include_once("dbcon.php");
$iddep = isset($_POST['p'])?$_POST['p']:'';

if ($iddep != '') {
    $q = $db->query("SELECT idjab, jabatan FROM jabatan2 WHERE iddep='$iddep' ORDER BY idjab ASC");
    echo "<div style='max-height:250px; overflow:auto; border:1px solid #ddd; padding:10px;'>";

    while ($r = $q->fetch_assoc()) {
        echo "
        <div style='margin-bottom:10px;'>
            <label style='cursor:pointer; display:block;'>
                <input type='checkbox' name='idjab[]' value='{$r['idjab']}' style='margin-right:8px; vertical-align:middle;'>
                {$r['jabatan']}
            </label>
        </div>";
    }
    echo "</div>";
}