<?php
// 1. Include Composer's autoloader
require_once __DIR__ . '/vendor/autoload.php';

// 2. Algolia Configuration
// Replace these with the keys from your Algolia Dashboard -> Settings -> API Keys
$algoliaAppId = 'WJ82YMELAX'; 
$algoliaAdminKey = '987d2a96b60a6a8562a6998382b8b5c6';
$indexName = 'movies';

// Initialize the Algolia client
$client = \Algolia\AlgoliaSearch\Api\SearchClient::create($algoliaAppId, $algoliaAdminKey);

// 3. MySQL Database Configuration
$host = '127.0.0.1';
$db   = 'movies_db';
$user = 'root';      // Default XAMPP username
$pass = '';          // Default XAMPP password (leave blank for XAMPP)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    // Establish database connection
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // 4. Retrieve records from MySQL
    // The table in your movies_db database is named 'moviedb'
    $stmt = $pdo->query('SELECT * FROM moviedb');
    $movies = $stmt->fetchAll();
    
    $recordsToSync = [];
    
    // 5. Format the data
    foreach ($movies as $movie) {
        $movie['objectID'] = $movie['id'];

        if (isset($movie['genre'])) {
            $movie['genres'] = array_filter(array_map('trim', explode(',', $movie['genre'])));
        }

        if (isset($movie['poster_url'])) {
            $movie['poster_url'] = $movie['poster_url'];
            $movie['poster_path'] = $movie['poster_url'];
        }

        $recordsToSync[] = $movie;
    }
    
    // 6. Push data to Algolia
    // saveObjects automatically handles batching for better performance
    $client->saveObjects($indexName, $recordsToSync);
    
    echo "Success! Synced " . count($recordsToSync) . " movie records to Algolia.";

} catch (\PDOException $e) {
    echo "Database Error: " . $e->getMessage();
} catch (\Exception $e) {
    echo "Algolia Sync Error: " . $e->getMessage();
}
?>