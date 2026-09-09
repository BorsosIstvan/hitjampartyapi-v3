<?php
// --- CORS BIZTONSÁG ---
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// --- SQLITE ADATBÁZIS MEGNYITÁSA ÉS BŐVÍTÉSE ---
$db_file = __DIR__ . '/hitjamparty.db';
$db = new PDO("sqlite:" . $db_file);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// 1. Felhasználók tábla
$db->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    score INTEGER DEFAULT 0,
    coins INTEGER DEFAULT 0
)");

// 2. Megvásárolt és aktív lemezek követése játékosonként
$db->exec("CREATE TABLE IF NOT EXISTS user_albums (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL,
    album_id TEXT NOT NULL,
    is_active INTEGER DEFAULT 1,
    UNIQUE(username, album_id)
)");

// --- KÉRÉS FELDOLGOZÁSA ---
$data = json_decode(file_get_contents("php://input"));

if (empty($data->username) || empty($data->password)) {
    echo json_encode(["success" => false, "error" => "Minden mezőt ki kell tölteni!"]);
    exit();
}

$username = trim($data->username);
$password = $data->password;
$action = isset($data->action) ? $data->action : 'login';

try {
    if ($action === 'register') {
        // --- REGISZTRÁCIÓ LOGIKA ---
        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $db->prepare("INSERT INTO users (username, password_hash) VALUES (:username, :password_hash)");
        $stmt->execute([':username' => $username, ':password_hash' => $password_hash]);

        // Regisztrációkor azonnal odaadjuk az ingyenes alap Retro lemezt is
        $ins_album = $db->prepare("INSERT INTO user_albums (username, album_id, is_active) VALUES (:username, 'retro-party', 1)");
        $ins_album->execute([':username' => $username]);

        echo json_encode([
            "success" => true,
            "message" => "Sikeres regisztráció! Most már beléphetsz.",
            "username" => $username,
            "score" => 0,
            "coins" => 0
        ]);
    } else {
        // --- BELÉPÉS LOGIKA ---
        $stmt = $db->prepare("SELECT username, password_hash, score, coins FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {

            // Biztonsági ellenőrzés: ha régi fiók és nincs még lemeze, megkapja a retrot
            $check_album = $db->prepare("SELECT id FROM user_albums WHERE username = :username AND album_id = 'retro-party'");
            $check_album->execute([':username' => $username]);
            if (!$check_album->fetch()) {
                $ins_album = $db->prepare("INSERT INTO user_albums (username, album_id, is_active) VALUES (:username, 'retro-party', 1)");
                $ins_album->execute([':username' => $username]);
            }

            // Kilistázzuk a felhasználó lemezeit az SQLite-ból
            $albums_stmt = $db->prepare("SELECT album_id, is_active FROM user_albums WHERE username = :username");
            $albums_stmt->execute([':username' => $username]);
            $user_albums = $albums_stmt->fetchAll(PDO::FETCH_ASSOC);

            $owned = [];
            $active = [];
            foreach ($user_albums as $ua) {
                $owned[] = $ua['album_id'];
                if ((int)$ua['is_active'] === 1) {
                    $active[] = $ua['album_id'];
                }
            }

            echo json_encode([
                "success" => true,
                "username" => $user['username'],
                "score" => (int)$user['score'],
                "coins" => (int)$user['coins'],
                "ownedAlbums" => $owned,
                "activeAlbumIds" => $active
            ]);

        } else {
            echo json_encode(["success" => false, "error" => "Hibás felhasználónév vagy jelszó!"]);
        }
    }
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo json_encode(["success" => false, "error" => "Ez a felhasználónév már foglalt!"]);
    } else {
        echo json_encode(["success" => false, "error" => "Szerver hiba történt: " . $e->getMessage()]);
    }
}
?>