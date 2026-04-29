<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Load words from JSON database
$jsonFile = __DIR__ . '/../data/words.json';

if (!file_exists($jsonFile)) {
    http_response_code(500);
    echo json_encode(['error' => 'Database not found']);
    exit;
}

$jsonData = file_get_contents($jsonFile);
$database = json_decode($jsonData, true);

if (!$database || !isset($database['words'])) {
    http_response_code(500);
    echo json_encode(['error' => 'Invalid database format']);
    exit;
}

// Get search query
$query = isset($_GET['q']) ? trim(strtolower($_GET['q'])) : '';
$limit = isset($_GET['limit']) ? min((int)$_GET['limit'], 20) : 8;

if (empty($query) || strlen($query) < 1) {
    echo json_encode(['results' => [], 'query' => $query]);
    exit;
}

// Search words that start with the query
$results = [];
$startsWith = [];
$contains = [];

foreach ($database['words'] as $item) {
    $word = strtolower($item['word']);
    
    if (strpos($word, $query) === 0) {
        // Word starts with query - higher priority
        $startsWith[] = $item;
    } elseif (strpos($word, $query) !== false) {
        // Word contains query
        $contains[] = $item;
    }
}

// Sort startsWith by word length (shorter = more relevant)
usort($startsWith, function($a, $b) {
    return strlen($a['word']) - strlen($b['word']);
});

// Merge: startsWith first, then contains
$results = array_merge($startsWith, $contains);
$results = array_slice($results, 0, $limit);

// Add highlight positions for frontend
foreach ($results as &$item) {
    $pos = strpos(strtolower($item['word']), $query);
    $item['match_start'] = $pos;
    $item['match_length'] = strlen($query);
}

echo json_encode([
    'results' => $results,
    'query' => $query,
    'total' => count($results)
]);
