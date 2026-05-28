<?php
session_name('USER_SESSION');
session_start();
session_destroy();
header('Location: ../index.php');
exit();
