<?php
require 'backend/db.php';
 = getDBConnection();
 = " SELECT id,email,status FROM user_accounts WHERE email IN maestrangkikay63@gmail.com benjobollozaaquino@gmail.com \;
 = ->query();
var_export(->fetchAll(PDO::FETCH_ASSOC));
?>
