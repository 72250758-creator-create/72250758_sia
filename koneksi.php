<?php
$host = "localhost";
$user = "root";
$pass = "";
$db  = "db_758";

$koneksi = new mysqli($host, $user, $pass, $db);

if($koneksi->connect_error) {
    die("Gagal Terhubung Karena". $koneksi->connect_error);
}

?>