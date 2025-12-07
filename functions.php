<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_config.php';
global $link;

function is_logged_in(): bool {
    return isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
}

function require_login() {
    if (!is_logged_in()) {
        header("location: index.php");
        exit;
    }
}

function validate_email(string $email): bool {
    $sanitized_email = filter_var($email, FILTER_SANITIZE_EMAIL);
    return filter_var($sanitized_email, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_password_strength(string $password): bool {
    return preg_match('/^(?=.*[A-Z])(?=.*\d).{6,}$/', $password);
}

function get_user_data(int $user_id): ?array {
    global $link;
    $sql = "SELECT id, nome, username, email, foto, data_nascimento, genero FROM usuarios WHERE id = ?"; 
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        return $data;
    }
    return null;
}

function toggle_like(int $post_id, string $action): bool {
    global $link;
    if ($action === 'add') {
        $sql = "UPDATE posts SET curtidas = curtidas + 1 WHERE id = ?";
    } elseif ($action === 'remove') {
        $sql = "UPDATE posts SET curtidas = GREATEST(curtidas - 1, 0) WHERE id = ?";
    } else {
        return false;
    }
    
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $post_id);
        $success = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $success;
    }
    return false;
}

function toggle_follow(int $follower_id, int $followed_id, string $action): bool {
    global $link;
    if ($action == 'follow') {
        $sql = "INSERT INTO seguidores (seguidor_id, seguido_id) VALUES (?, ?)";
    } else {
        $sql = "DELETE FROM seguidores WHERE seguidor_id = ? AND seguido_id = ?";
    }
    
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $follower_id, $followed_id);
        $success = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $success;
    }
    return false;
}

function get_feed_posts(int $user_id): array {
    global $link;
    $sql = "
        SELECT 
            p.id AS post_id, 
            p.conteudo, 
            p.curtidas, 
            p.data_criacao, 
            u.id AS usuario_id, 
            u.nome, 
            u.username,
            u.foto
        FROM posts p
        INNER JOIN usuarios u ON p.usuario_id = u.id
        WHERE p.usuario_id IN (
            SELECT seguido_id FROM seguidores WHERE seguidor_id = ?
            UNION
            SELECT ?
        )
        ORDER BY p.data_criacao DESC
        LIMIT 50
    ";

    $posts = [];
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $posts[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    return $posts;
}
?>