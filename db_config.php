<?php
// Configurações do Banco de Dados
// ATENÇÃO: Substitua pelos dados reais da sua hospedagem!
define('DB_SERVER', 'sql302.infinityfree.com');
define('DB_USERNAME', 'if0_40622310');
define('DB_PASSWORD', '2R8TaQJlcWx');
define('DB_NAME', 'if0_40622310_rede'); 

$link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if($link === false){
    die("ERRO: Não foi possível conectar. " . mysqli_connect_error());
}
?>