<?php
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true ||$_SESSION ||$_SESSION['role']!=='admin'){
    header("Location: kullanicigiris.php");
    exit;
}