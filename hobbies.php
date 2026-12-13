
<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    exit(json_encode(["message" => "Erreur de connexion"]));
}

$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents("php://input"), true) ?? [];

function response($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        response(["message" => "Connexion requise"], 401);
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        response(["message" => "Accès interdit"], 403);
    }
}

switch ($resource) {

    case 'hobbies':
        if ($method === 'GET') {
            $stmt = $pdo->query("SELECT * FROM hobbies");
            response($stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        break;

    case 'users':
        if ($method === 'POST') {
            $stmt = $pdo->prepare(
                "INSERT INTO users (username, password) VALUES (?, ?)"
            );
            try {
                $stmt->execute([
                    $data['username'],
                    password_hash($data['password'], PASSWORD_DEFAULT)
                ]);
                response(["message" => "Inscription réussie"], 201);
            } catch (PDOException $e) {
                response(["message" => "Nom d'utilisateur déjà utilisé"], 409);
            }
        }

        if ($method === 'GET') {
            requireAdmin();
            $stmt = $pdo->query(
                "SELECT id, username, role, description FROM users"
            );
            response($stmt->fetchAll(PDO::FETCH_ASSOC));
        }

        if ($method === 'PUT') {
            requireLogin();

            if ($id !== (int)$_SESSION['user_id']) {
                requireAdmin();
            }

            $stmt = $pdo->prepare(
                "UPDATE users SET description = ?, profile_completed = 1 WHERE id = ?"
            );
            $stmt->execute([$data['description'] ?? '', $id]);
            response(["message" => "Profil modifié"]);
        }

        if ($method === 'DELETE') {
            requireAdmin();
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            response(["message" => "Utilisateur supprimé"]);
        }
        break;

    case 'login':
        if ($method === 'POST') {
            $stmt = $pdo->prepare(
                "SELECT * FROM users WHERE username = ?"
            );
            $stmt->execute([$data['username']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($data['password'], $user['password'])) {
                response(["message" => "Identifiants incorrects"], 401);
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];

            response([
                "message" => "Connexion réussie",
                "username" => $user['username'],
                "role" => $user['role']
            ]);
        }
        break;

    case 'logout':
        if ($method === 'POST') {
            session_destroy();
            response(["message" => "Déconnexion réussie"]);
        }
        break;

    case 'me':
        if ($method === 'GET') {
            requireLogin();

            $stmt = $pdo->prepare(
                "SELECT id, username, description, role FROM users WHERE id = ?"
            );
            $stmt->execute([$_SESSION['user_id']]);
            response($stmt->fetch(PDO::FETCH_ASSOC));
        }
        break;

    case 'stats':
        if ($method === 'GET') {
            requireAdmin();

            $users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

            $hobbies = $pdo->query(
                "SELECT h.nom, COUNT(uh.user_id) AS total
                 FROM hobbies h
                 LEFT JOIN user_hobbies uh ON h.id = uh.hobby_id
                 GROUP BY h.id, h.nom
                 ORDER BY total DESC"
            )->fetchAll(PDO::FETCH_ASSOC);

            response([
                "total_users" => $users,
                "hobbies" => $hobbies
            ]);
        }
        break;
 
    case 'selections':
        requireLogin();

        $userId = $_SESSION['user_id'];

        if ($method === 'GET') {
            $stmt = $pdo->prepare(
                "SELECT h.id, h.nom
                 FROM hobbies h
                 JOIN user_hobbies uh ON h.id = uh.hobby_id
                 WHERE uh.user_id = ?"
            );
            $stmt->execute([$userId]);
            response($stmt->fetchAll(PDO::FETCH_ASSOC));
        }

        if ($method === 'POST' || $method === 'PUT') {
            $hobbyIds = $data['hobby_ids'] ?? [];

            if (!is_array($hobbyIds)) {
                response(["message" => "Liste invalide"], 400);
            }

            $pdo->beginTransaction();

            try {
                if ($method === 'PUT') {
                    $stmt = $pdo->prepare(
                        "DELETE FROM user_hobbies WHERE user_id = ?"
                    );
                    $stmt->execute([$userId]);
                }

                $stmt = $pdo->prepare(
                    "INSERT IGNORE INTO user_hobbies (user_id, hobby_id)
                     SELECT ?, id FROM hobbies WHERE id = ?"
                );

                foreach ($hobbyIds as $hobbyId) {
                    $stmt->execute([$userId, (int)$hobbyId]);
                }

                $pdo->commit();
                response(["message" => "Sélections enregistrées"]);
            } catch (Exception $e) {
                $pdo->rollBack();
                response(["message" => "Erreur lors de l'enregistrement"], 500);
            }
        }

        if ($method === 'DELETE') {
            if ($id === null) {
                response(["message" => "Identifiant du hobby manquant"], 400);
            }

            $stmt = $pdo->prepare(
                "DELETE FROM user_hobbies WHERE user_id = ? AND hobby_id = ?"
            );
            $stmt->execute([$userId, $id]);
            response(["message" => "Hobby retiré"]);
        }
        break;

    default:
        response(["message" => "Méthode non autorisée"], 405);
}

response(["message" => "Méthode non autorisée"], 405);
