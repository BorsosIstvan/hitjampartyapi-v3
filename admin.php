<?php
// --- CORS BIZTONSÁG ---
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// --- SQLITE ADATBÁZIS MEGNYITÁSA ---
$db_file = __DIR__ . '/hitjamparty.db';

try {
    $db = new PDO("sqlite:" . $db_file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Lekérjük az összes felhasználót a pontjaik szerinti csökkenő sorrendben
    $stmt = $db->query("SELECT username, score, coins FROM users ORDER BY score DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $admin_data = [];

    // 2. Minden felhasználóhoz kigyűjtjük a megvásárolt albumait a user_albums táblából
    foreach ($users as $user) {
        $album_stmt = $db->prepare("SELECT album_id FROM user_albums WHERE username = :username");
        $album_stmt->execute([':username' => $user['username']]);
        $albums = $album_stmt->fetchAll(PDO::FETCH_COLUMN); // Csak a neveket gyűjti ki egy sima tömbbe

        // Ha nincs még albuma (pl. nagyon régi regisztráció), alapból odaírjuk a retro-partyt
        if (empty($albums)) {
            $albums = ['retro-party'];
        }

        // Összerakjuk a végső csomagot a React számára
        $admin_data[] = [
            "username" => $user['username'],
            "score" => (int)$user['score'],
            "coins" => (int)$user['coins'],
            "ownedAlbums" => implode(', ', $albums) // Szépen, vesszővel elválasztva fűzzük össze a gombokhoz
        ];
    }

    echo json_encode([
        "success" => true,
        "users" => $admin_data
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "error" => "Admin adatbázis hiba: " . $e->getMessage()
    ]);
}
?>
