<?php
require_once 'functions.php';
require_login();

$user_id = $_SESSION["id"];
$username = $_SESSION["username"];
$post_content_err = "";

// Lógica para Criar Novo Post
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['new_post'])) {
    $content = trim($_POST['content']);

    if (empty($content)) {
        $post_content_err = "O campo de post não pode estar vazio.";
    } else {
        $sql = "INSERT INTO posts (usuario_id, conteudo) VALUES (?, ?)";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "is", $user_id, $content);
            if (mysqli_stmt_execute($stmt)) {
                header("location: feed.php");
                exit;
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Lógica para Curtir/Descurtir Post
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['post_id']) && isset($_GET['action'])) {
    $post_id = (int)$_GET['post_id'];
    $action = $_GET['action'];

    toggle_like($post_id, $action);
    header("location: feed.php");
    exit;
}

$posts = get_feed_posts($user_id);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Feed</title>
</head>
<body>
    <h1>Bem-vindo, <?php echo htmlspecialchars($username); ?>!</h1>
    <p>
        <a href="logout.php">Sair</a> | 
        <a href="perfil.php">Meu Perfil</a> | 
        <a href="pesquisa.php">Pesquisar Usuários</a>
    </p>
    
    <h2>Criar Novo Post</h2>
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        <textarea name="content" placeholder="O que você está pensando?" rows="3" required></textarea>
        <div style="color:red;"><?php echo $post_content_err; ?></div>
        <input type="submit" name="new_post" value="Postar">
    </form>
    
    <h2>Feed de Posts</h2>
    <?php if (empty($posts)): ?>
        <p>Não há posts para exibir. Comece a seguir usuários ou crie seu primeiro post!</p>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
            <div style="border: 1px solid #ccc; margin-bottom: 15px; padding: 10px;">
                <p>
                    <img src="uploads/<?php echo htmlspecialchars($post['foto'] ?? 'default.jpg'); ?>" alt="Foto de Perfil" style="width: 30px; height: 30px; border-radius: 50%;">
                    <strong><?php echo htmlspecialchars($post['username']); ?></strong>
                </p>
                <p><?php echo htmlspecialchars($post['conteudo']); ?></p>
                <p>
                    Curtidas: **<?php echo htmlspecialchars($post['curtidas']); ?>** <?php 
                    // Como não há tabela 'likes', usamos um link simples de incrementa/decrementa para simular o botão
                    $current_likes = $post['curtidas'];
                    if ($current_likes > 0) {
                        echo '<a href="feed.php?post_id=' . $post['post_id'] . '&action=remove"> [Descurtir] </a>';
                    } else {
                        echo '<a href="feed.php?post_id=' . $post['post_id'] . '&action=add"> [Curtir] </a>';
                    }
                    ?>
                </p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>