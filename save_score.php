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

// --- SQLITE ADATBÁZIS MEGNYITÁSA ---
$db_file = __DIR__ . '/hitjamparty.db';
$db = new PDO("sqlite:" . $db_file);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Beolvassuk a React-ből érkező JSON csomagot
$data = json_decode(file_get_contents("php://input"));

if (empty($data->username)) {
    echo json_encode(["success" => false, "error" => "Hiányzó felhasználónév!"]);
    exit();
}

$username = trim($data->username);
// Ha a pont vagy az érme nincs megadva, alapértelmezetten 0-nak vesszük
$score = isset($data->score) ? (int)$data->score : 0;
$coins = isset($data->coins) ? (int)$data->coins : 0;

try {
    // SZIGORÚ ELLENŐRZÉS: Csak akkor írjuk felül az adatokat, ha az új pontszám nagyobb vagy egyenlő
    // (Ez megvédi a játékost, ha véletlenül egy korábbi mentés régebbi adatot küldene be)
    $check_stmt = $db->prepare("SELECT score, coins FROM users WHERE username = :username");
    $check_stmt->execute([':username' => $username]);
    $user = $check_stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Frissítjük a rekordot az adatbázisban
        $stmt = $db->prepare("UPDATE users SET score = :score, coins = :coins WHERE username = :username");
        $stmt->execute([
            ':score' => max($score, (int)$user['score']), // Mindig a legmagasabb pontot hagyjuk meg
            ':coins' => $coins, // Az érmék száma viszont folyamatosan változhat (költés miatt is)
            ':username' => $username
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Pontszámok sikeresen mentve a Pi-re! 💾",
            "score" => max($score, (int)$user['score']),
            "coins" => $coins
        ]);
    } else {
        echo json_encode(["success" => false, "error" => "A felhasználó nem található."]);
    }

} catch (PDOException $e) {
    echo json_encode(["success" => false, "error" => "Adatbázis hiba: " . $e->getMessage()]);
}
?>