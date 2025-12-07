<?php
require_once 'functions.php';
require_login();

$user_id = $_SESSION["id"];
$user_data = get_user_data($user_id);

if (!$user_data) { die("Erro: Usuário não encontrado."); }

$upload_err = $update_err = $success_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Alterar Imagem de Perfil
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == UPLOAD_ERR_OK) {
        $target_dir = "uploads/"; // Certifique-se que essa pasta exista no seu servidor
        
        // Simplesmente salva o arquivo no DB como um BLOB. Se o servidor do InfinityFree não suportar BLOBs grandes, isso pode falhar.
        $foto_conteudo = file_get_contents($_FILES["profile_image"]["tmp_name"]);

        $sql = "UPDATE usuarios SET foto = ? WHERE id = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            // 'sb' -> string para o nome, blob para a foto (simplesmente usando o conteúdo)
            // Nota: Se usar o tipo LONGBLOB, o bind pode ser 's' ou 'b'. 
            // Para simplicidade, assumindo que a coluna 'foto' é um campo de texto (VARCHAR) para o nome do arquivo, como era no código anterior:
            // Vamos manter a lógica anterior que salva o nome do arquivo, mas o DB da prof usa LONGBLOB.
            
            // Tentativa de salvar como BLOB:
            if ($stmt = mysqli_prepare($link, "UPDATE usuarios SET foto = ? WHERE id = ?")) {
                 mysqli_stmt_bind_param($stmt, "si", $foto_conteudo, $user_id);
                 if (mysqli_stmt_execute($stmt)) {
                    $success_msg .= "Imagem de perfil atualizada! (Nota: O script SQL usa LONGBLOB para foto, o que pode exigir ajuste)";
                 } else {
                    $upload_err = "Erro ao salvar BLOB. Tente usar uma foto menor ou ajustar a lógica.";
                 }
                 mysqli_stmt_close($stmt);
            }
        }
    }
    
    // 2. Alterar Outras Informações (nome)
    if (isset($_POST['update_info'])) {
        $new_name = trim($_POST['name']);
        if (!empty($new_name)) {
            $sql = "UPDATE usuarios SET nome = ? WHERE id = ?";
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, "si", $new_name, $user_id);
                if (mysqli_stmt_execute($stmt)) {
                    $user_data['nome'] = $new_name; 
                    $success_msg .= "Informações atualizadas! ";
                } else {
                    $update_err = "Erro ao atualizar informações.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Meu Perfil</title>
</head>
<body>
    <h1>Meu Perfil</h1>
    
    <?php if (!empty($success_msg)) echo '<p style="color:green;">' . $success_msg . '</p>'; ?>
    <?php if (!empty($upload_err)) echo '<p style="color:red;">' . $upload_err . '</p>'; ?>
    <?php if (!empty($update_err)) echo '<p style="color:red;">' . $update_err . '</p>'; ?>
    
    <h2>Informações Atuais</h2>
    <div>
        [Imagem de Perfil]
    </div>
    <p>Nome: **<?php echo htmlspecialchars($user_data['nome']); ?>**</p>
    <p>Username: **@<?php echo htmlspecialchars($user_data['username']); ?>**</p>
    
    <h2>Alterar Imagem de Perfil</h2>
    <form action="perfil.php" method="post" enctype="multipart/form-data">
        <input type="file" name="profile_image" accept="image/*" required>
        <input type="submit" value="Alterar Imagem">
    </form>

    <h2>Alterar Informações</h2>
    <form action="perfil.php" method="post">
        <div>
            <label>Nome Completo:</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($user_data['nome']); ?>" required>
        </div>
        <input type="submit" name="update_info" value="Salvar Alterações">
    </form>
    
    <p><a href="feed.php">Voltar para o Feed</a></p>
</body>
</html>