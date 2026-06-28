<?php
$hash = password_hash('password', PASSWORD_BCRYPT);
echo $hash;
echo '<br>';
echo password_verify('password', $hash) ? 'OK' : 'FAIL';