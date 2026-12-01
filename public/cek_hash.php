<?php
$passwordBaru = 'ortu123';
echo "password hash :";
echo password_hash($passwordBaru, PASSWORD_DEFAULT);