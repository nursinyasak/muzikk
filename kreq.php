<?php
// Oturumu başlatmak zorundasın, yoksa $_SESSION dizisi boş döner
session_start(); 
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true){
    header("Location: kullanicigiris.php");
    exit;
}
?>