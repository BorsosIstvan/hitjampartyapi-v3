<?php
// --- CORS BIZTONSÁG ---
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$db_file = __DIR__ . '/hitjamparty.db';
$db = new PDO("sqlite:" . $db_file);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$data = json_decode(file_get_contents("php://input"));

if (empty($data->username) || empty($data->action)) {
    echo json_encode(["success" => false, "error" => "Hiányzó paraméterek!"]);
    exit();
}

$username = trim($data->username);
$action = $data->action; // 'buy' vagy 'toggle'

try {
    if ($action === 'buy') {
        // --- ALBUM VÁSÁRLÁS MENTÉSE ---
        $album_id = $data->album_id;
        $new_coins = (int)$data->coins;

        // 1. Levonjuk a pénzt a felhasználótól
        $stmt1 = $db->prepare("UPDATE users SET coins = :coins WHERE username = :username");
        $stmt1->execute([':coins' => $new_coins, ':username' => $username]);

        // 2. Beírjuk a megvásárolt lemezt a raktárába aktívként
        $stmt2 = $db->prepare("INSERT OR IGNORE INTO user_albums (username, album_id, is_active) VALUES (:username, :album_id, 1)");
        $stmt2->execute([':username' => $username, ':album_id' => $album_id]);

        echo json_encode(["success" => true, "message" => "Vásárlás elmentve az SQLite-ba! 🪙"]);
    }

    if ($action === 'toggle') {
        // --- PIPÁK (AKTÍV ÁLLAPOTOK) MENTÉSE ---
        $active_ids = $data->activeAlbumIds; // Ez egy lista a bepipált ID-kkal a Reactből

        // 1. Először minden lemezét lekapcsoljuk nullára (0)
        $stmt1 = $db->prepare("UPDATE user_albums SET is_active = 0 WHERE username = :username");
        $stmt1->execute([':username' => $username]);

        // 2. Majd a listában szereplőket visszakapcsoljuk egyre (1)
        if (!empty($active_ids)) {
            $stmt2 = $db->prepare("UPDATE user_albums SET is_active = 1 WHERE username = :username AND album_id = :album_id");
            foreach ($active_ids as $aid) {
                $stmt2->execute([':username' => $username, ':album_id' => $aid]);
            }
        }

        echo json_encode(["success" => true, "message" => "Raktár pipák szinkronizálva! 📦"]);
    }

} catch (PDOException $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>