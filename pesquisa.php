<?php
require_once 'functions.php';
require_login();

$user_id = $_SESSION["id"];
$search_query = "";
$search_results = [];

// Lógica para Seguir/Deixar de Seguir
if ($_SERVER["REQUEST_METHOD"] == "GET" && (isset($_GET['follow_id']) || isset($_GET['unfollow_id']))) {
    $target_id = isset($_GET['follow_id']) ? (int)$_GET['follow_id'] : (int)$_GET['unfollow_id'];
    $action = isset($_GET['follow_id']) ? 'follow' : 'unfollow';

    toggle_follow($user_id, $target_id, $action);
    
    $search_query = $_GET['q'] ?? '';
    header("location: pesquisa.php?q=" . urlencode($search_query));
    exit;
}

// Lógica para Pesquisa
if ($_SERVER["REQUEST_METHOD"] == "POST" || isset($_GET['q'])) {
    $search_query = trim($_POST['search_query'] ?? ($_GET['q'] ?? ''));
    
    if (!empty($search_query)) {
        $search_term = "%" . $search_query . "%";
        $sql = "
            SELECT 
                u.id, u.nome, u.username, u.foto,
                (SELECT id FROM seguidores WHERE seguidor_id = ? AND seguido_id = u.id) as is_following_id
            FROM usuarios u
            WHERE u.id != ? AND (u.nome LIKE ? OR u.username LIKE ?)
            ORDER BY u.nome
            LIMIT 20
        ";

        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "iiss", $user_id, $user_id, $search_term, $search_term);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $row['is_following'] = !is_null($row['is_following_id']);
                $search_results[] = $row;
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Pesquisar Usuários</title>
</head>
<body>
    <h1>Pesquisar Usuários</h1>
    
    <form action="pesquisa.php" method="post">
        <input type="text" name="search_query" placeholder="Pesquisar por nome ou username..." value="<?php echo htmlspecialchars($search_query); ?>" required>
        <input type="submit" name="search" value="Buscar">
    </form>
    
    <h2>Resultados</h2>
    <?php if (empty($search_results) && !empty($search_query)): ?>
        <p>Nenhum usuário encontrado para "<?php echo htmlspecialchars($search_query); ?>".</p>
    <?php elseif (!empty($search_results)): ?>
        <?php foreach ($search_results as $user): ?>
            <div style="border: 1px solid #eee; margin-bottom: 10px; padding: 10px;">
                [Imagem de Perfil]
                <p>
                    Nome: **<?php echo htmlspecialchars($user['nome']); ?>** (@<?php echo htmlspecialchars($user['username']); ?>)
                </p>
                
                <?php if ($user['is_following']): ?>
                    <a href="pesquisa.php?unfollow_id=<?php echo $user['id']; ?>&q=<?php echo urlencode($search_query); ?>">
                        [Remover Seguidor]
                    </a>
                <?php else: ?>
                    <a href="pesquisa.php?follow_id=<?php echo $user['id']; ?>&q=<?php echo urlencode($search_query); ?>">
                        [Seguir]
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <p><a href="feed.php">Voltar para o Feed</a></p>
</body>
</html>