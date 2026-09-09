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

try {
    $db = new PDO("sqlite:" . $db_file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->target_user) || empty($data->field)) {
        echo json_encode(["success" => false, "error" => "Hiányzó paraméterek!"]);
        exit();
    }

    $target_user = trim($data->target_user);
    $field = $data->field; // 'score', 'coins', 'add_album', 'remove_album'
    $value = $data->value;

    if ($field === 'score' || $field === 'coins') {
        // --- PONT VAGY COIN MÓDOSÍTÁSA ---
        $stmt = $db->prepare("UPDATE users SET $field = :val WHERE username = :username");
        $stmt->execute([':val' => (int)$value, ':username' => $target_user]);
        echo json_encode(["success" => true, "message" => "Adat sikeresen frissítve!"]);
    } 
    
    else if ($field === 'add_album') {
        // --- ALBUM ADÁSA ADMINKÉNT ---
        $stmt = $db->prepare("INSERT OR IGNORE INTO user_albums (username, album_id, is_active) VALUES (:username, :album_id, 1)");
        $stmt->execute([':username' => $target_user, ':album_id' => $value]);
        echo json_encode(["success" => true, "message" => "Album sikeresen hozzáadva!"]);
    } 
    
    else if ($field === 'remove_album') {
        // --- ALBUM ELVÉTELE ADMINKÉNT ---
        // A 'retro-party'-t biztonsági okokból nem engedjük letörölni
        if ($value === 'retro-party') {
            echo json_encode(["success" => false, "error" => "Az alapértelmezett Retro album nem vehető el!"]);
            exit();
        }
        $stmt = $db->prepare("DELETE FROM user_albums WHERE username = :username AND album_id = :album_id");
        $stmt->execute([':username' => $target_user, ':album_id' => $value]);
        echo json_encode(["success" => true, "message" => "Album sikeresen elvéve!"]);
    }

} catch (PDOException $e) {
    echo json_encode(["success" => false, "error" => "Admin adatbázis hiba: " . $e->getMessage()]);
}
?>
