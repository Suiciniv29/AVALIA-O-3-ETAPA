<?php
require_once 'functions.php';

if (is_logged_in()) {
    header("location: feed.php");
    exit;
}

$name = $username = $email = $dob = $gender = "";
$name_err = $username_err = $email_err = $password_err = $confirm_password_err = $dob_err = $gender_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty(trim($_POST["name"]))) { $name_err = "Por favor, insira seu nome completo."; } else { $name = trim($_POST["name"]); }
    
    if (empty(trim($_POST["username"]))) { $username_err = "Por favor, insira um nome de usuário."; } else {
        $username = trim($_POST["username"]);
        $sql = "SELECT id FROM usuarios WHERE username = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) >= 1) { $username_err = "Este nome de usuário já está em uso."; }
            mysqli_stmt_close($stmt);
        }
    }
    
    if (empty(trim($_POST["email"]))) { $email_err = "Por favor, insira um e-mail.";
    } elseif (!validate_email(trim($_POST["email"]))) { $email_err = "Formato de e-mail inválido.";
    } else {
        $email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
        $sql = "SELECT id FROM usuarios WHERE email = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) >= 1) { $email_err = "Este e-mail já está cadastrado."; }
            mysqli_stmt_close($stmt);
        }
    }

    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];
    if (empty($password)) { $password_err = "Por favor, insira uma senha."; } 
    elseif (!validate_password_strength($password)) { $password_err = "Mínimo 6 caracteres, 1 maiúscula, 1 número."; }
    if (empty($confirm_password)) { $confirm_password_err = "Por favor, confirme a senha."; } 
    elseif ($password !== $confirm_password) { $confirm_password_err = "As senhas não coincidem."; }

    $dob = trim($_POST["dob"]);
    if (empty($dob) || strtotime($dob) === false || strtotime($dob) > time()) { $dob_err = "Data de nascimento inválida."; }
    $allowed_genders = ['feminino', 'masculino', 'outro'];
    $gender = strtolower($_POST["gender"] ?? '');
    if (empty($gender) || !in_array($gender, $allowed_genders)) { $gender_err = "Por favor, selecione um gênero válido."; }

    if (empty($name_err) && empty($username_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err) && empty($dob_err) && empty($gender_err)) {
        $sql = "INSERT INTO usuarios (nome, username, email, senha, data_nascimento, genero) VALUES (?, ?, ?, ?, ?, ?)";
        if ($stmt = mysqli_prepare($link, $sql)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            mysqli_stmt_bind_param($stmt, "ssssss", $name, $username, $email, $hashed_password, $dob, $gender);
            if (mysqli_stmt_execute($stmt)) {
                header("location: index.php");
                exit;
            } else { echo "Ops! Algo deu errado ao tentar salvar. Tente novamente mais tarde."; }
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cadastro</title>
</head>
<body>
    <h2>Cadastro de Usuário</h2>
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        <div>
            <label>Nome Completo</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>">
            <span style="color:red;"><?php echo $name_err; ?></span>
        </div>
        <div>
            <label>Nome de Usuário (username)</label>
            <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>">
            <span style="color:red;"><?php echo $username_err; ?></span>
        </div>
        <div>
            <label>Email</label>
            <input type="text" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <span style="color:red;"><?php echo $email_err; ?></span>
        </div>
        <div>
            <label>Senha</label>
            <input type="password" name="password">
            <span style="color:red;"><?php echo $password_err; ?></span>
        </div>
        <div>
            <label>Confirmação de Senha</label>
            <input type="password" name="confirm_password">
            <span style="color:red;"><?php echo $confirm_password_err; ?></span>
        </div>
        <div>
            <label>Data de Nascimento</label>
            <input type="date" name="dob" value="<?php echo htmlspecialchars($dob); ?>">
            <span style="color:red;"><?php echo $dob_err; ?></span>
        </div>
        <div>
            <label>Gênero</label>
            <select name="gender">
                <option value="">Selecione</option>
                <option value="Feminino" <?php echo (strtolower($gender) == 'feminino') ? 'selected' : ''; ?>>Feminino</option>
                <option value="Masculino" <?php echo (strtolower($gender) == 'masculino') ? 'selected' : ''; ?>>Masculino</option>
                <option value="Outro" <?php echo (strtolower($gender) == 'outro') ? 'selected' : ''; ?>>Outro</option>
            </select>
            <span style="color:red;"><?php echo $gender_err; ?></span>
        </div>
        <div>
            <input type="submit" value="Cadastrar">
        </div>
        <p>Já tem uma conta? <a href="index.php">Faça login</a>.</p>
    </form>
</body>
</html>