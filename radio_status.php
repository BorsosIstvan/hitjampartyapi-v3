<?php
// Foutrapportage aanzetten voor het geval dat
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Zorg dat de browser begrijpt dat we tekst/HTML tonen met UTF-8 codering
header('Content-Type: text/html; charset=UTF-8');

function get_current_song($radio_id) {
    $url = "https://myonlineradio.hu" . $radio_id;
    
    // We bootsen een browser na (User-Agent) zodat de radio-server de aanvraag accepteert
    $options = [
        "http" => [
            "method" => "GET",
            "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36\r\n" .
                        "X-Requested-With: XMLHttpRequest\r\n"
        ]
    ];
    
    $context = stream_context_create($options);
    
    try {
        $response = @file_get_contents($url, false, $context);
        if ($response !== false) {
            $data = json_decode($response, true);
            if (isset($data['now']) && !empty($data['now'])) {
                $artist = isset($data['now']['artist']) ? $data['now']['artist'] : 'Ismeretlen Előadó';
                $title = isset($data['now']['title']) ? $data['now']['title'] : 'Ismeretlen Cím';
                return "<b>" . htmlspecialchars($artist) . "</b> - " . htmlspecialchars($title);
            }
        }
        return "<i>Geen informatie (mogelijk reclame of nieuws)</i>";
    } catch (Exception $e) {
        return "Fout bij ophalen: " . $e->getMessage();
    }
}

// Data ophalen (2 = Retro Rádió, 23 = Rádió GaGa)
$retro = get_current_song(2);
$gaga = get_current_song(23);

// Output naar de browser
echo "<h1>📻 Live Radio Status</h1>";
echo "<p><b>Retro Rádió:</b> " . $retro . "</p>";
echo "<p><b>Rádió GaGa:</b> " . $gaga . "</p>";
echo "<br><small>Laatst bijgewerkt: " . date('H:i:s') . "</small>";
?>
