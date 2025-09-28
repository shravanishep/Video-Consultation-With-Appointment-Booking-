<?php
$conn = new mysqli("localhost","root","shravani@31","hospital_db");
if($conn->connect_error){
    die("Connection failed: ".$conn->connect_error);
}
?>