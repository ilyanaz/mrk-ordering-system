<?php 
//connect to sql database

$con=mysqli_connect("localhost", "root","","order");

if(mysqli_connect_errno()){
	echo "Error to connect data mysql..".mysqli_connect_errno();
}
?>