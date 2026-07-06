<?php
// c:/xampp/htdocs/ai-tools-directory/generate-tools.php
// Script to generate 1000+ new AI tools per category

// Suppress output buffering and allow long execution time
ini_set('max_execution_time', 0);
ini_set('memory_limit', '512M');
ob_implicit_flush(true);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';

echo "Starting massive AI tool generation...\n";

$pdo = db();

// Fetch categories
$stmt = $pdo->query("SELECT id, name FROM categories");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($categories)) {
    die("No categories found in the database. Please add categories first.\n");
}

$prefixes = ["Quantum", "Neuro", "Synapse", "Omni", "Cyber", "Aura", "Nova", "Apex", "Logic", "Mind", "Core", "Brain", "Echo", "Flux", "Zen", "Pulse", "Code", "Chat", "Vision", "Voice", "Deep", "Xtreme", "Auto", "Smart", "Geni", "Mega", "Hyper", "Ultra", "Alpha", "Beta"];
$suffixes = ["Forge", "Hub", "AI", "Gen", "Craft", "Lab", "Net", "Sphere", "Flow", "Wave", "Verse", "Sync", "Link", "Base", "ify", "ly", "io", "bot", "mate", "smith", "Pro", "Max", "Plus", "Lite", "Assist", "X", "One", "GPT", "ML", "Net"];
$pricings = ['Free', 'Freemium', 'Paid'];
$modelTypes = ['LLM', 'Image', 'Video', 'Audio', 'Code', 'Multimodal', 'Other'];

$toolsPerCategory = 1000;
$batchSize = 250; // Insert 250 at a time

$totalInserted = 0;

foreach ($categories as $cat) {
    echo "Processing category: {$cat['name']} (ID: {$cat['id']})\n";
    $catId = $cat['name']; // using for tags
    
    $batchValues = [];
    $batchParams = [];
    $insertedThisCategory = 0;

    for ($i = 0; $i < $toolsPerCategory; $i++) {
        // Generate name
        $prefix = $prefixes[array_rand($prefixes)];
        $suffix = $suffixes[array_rand($suffixes)];
        
        // Add some category specific flavor sometimes
        $nameBase = $prefix . (rand(0, 1) ? ' ' : '') . $suffix;
        if (rand(0, 3) == 0) {
            $catWord = explode(' ', $cat['name'])[0];
            $nameBase = $catWord . ' ' . $suffix;
        }
        
        $name = trim($nameBase) . " " . rand(1, 99); // ensure complete uniqueness
        
        $slug = slugify($name) . '-' . substr(md5(uniqid(mt_rand(), true)), 0, 6);
        $desc = "An advanced AI tool designed specifically for {$cat['name']}. $name utilizes cutting-edge machine learning algorithms to boost your productivity. It offers state-of-the-art capabilities tailored for your workflow.";
        $shortDesc = "Powerful {$cat['name']} AI assistant that enhances your productivity.";
        
        $pricing = $pricings[array_rand($pricings)];
        $modelType = $modelTypes[array_rand($modelTypes)];
        $tags = strtolower(str_replace(' ', ',', $cat['name'])) . ",ai,tool," . strtolower($prefix);
        $logoUrl = "https://ui-avatars.com/api/?name=" . urlencode(substr(str_replace(' ', '', $name), 0, 2)) . "&background=random&color=ffffff&size=150";
        
        $isFeatured = (rand(1, 100) <= 5) ? 1 : 0; // 5% chance
        $isTrending = (rand(1, 100) <= 10) ? 1 : 0; // 10% chance
        $viewCount = rand(50, 5000);
        
        // Build batch
        $batchValues[] = "(?, ?, ?, ?, ?, ?, ?, '#', '#', ?, ?, ?, ?, 1, ?)";
        array_push($batchParams, 
            $name, $slug, $desc, $shortDesc, $cat['id'], $tags, $pricing, 
            $logoUrl, $modelType, $isFeatured, $isTrending, $viewCount
        );

        if (count($batchValues) >= $batchSize) {
            $sql = "INSERT INTO tools (name, slug, description, short_description, category_id, tags, pricing, website_url, affiliate_url, logo_url, model_type, is_featured, is_trending, is_active, view_count) VALUES " . implode(", ", $batchValues);
            $insertStmt = $pdo->prepare($sql);
            $insertStmt->execute($batchParams);
            
            $insertedThisCategory += count($batchValues);
            $totalInserted += count($batchValues);
            echo "  Inserted $insertedThisCategory / $toolsPerCategory tools...\n";
            
            $batchValues = [];
            $batchParams = [];
        }
    }
    
    // Insert remaining
    if (count($batchValues) > 0) {
        $sql = "INSERT INTO tools (name, slug, description, short_description, category_id, tags, pricing, website_url, affiliate_url, logo_url, model_type, is_featured, is_trending, is_active, view_count) VALUES " . implode(", ", $batchValues);
        $insertStmt = $pdo->prepare($sql);
        $insertStmt->execute($batchParams);
        $insertedThisCategory += count($batchValues);
        $totalInserted += count($batchValues);
        echo "  Inserted $insertedThisCategory / $toolsPerCategory tools...\n";
    }
    
    echo "Finished category: {$cat['name']}.\n\n";
}

echo "Done! Total tools generated and inserted: $totalInserted\n";
?>
