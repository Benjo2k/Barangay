<?php
// Centralized officials data and image handling
// This ensures both homepage and about page use identical data and image logic

// Database connection for officials
require_once '../backend/config/database.php';
require_once '../backend/models/Official.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    $officialModel = new Official($pdo);
    
    // Fetch all officials
    $officials = $officialModel->getAllOfficials();
    $officials = array_values(array_filter($officials, function ($official) {
        return empty($official['is_archived']);
    }));
    
    // Organize officials by position for better display
    $organizedOfficials = [
        'captain' => [],
        'kagawad' => [],
        'sk_chairman' => [],
        'secretary' => [],
        'treasurer' => [],
        'others' => []
    ];
    
    foreach ($officials as $official) {
        $position = strtolower($official['position']);
        if (strpos($position, 'punong barangay') !== false || strpos($position, 'captain') !== false) {
            $organizedOfficials['captain'][] = $official;
        } elseif (strpos($position, 'kagawad') !== false) {
            $organizedOfficials['kagawad'][] = $official;
        } elseif (strpos($position, 'sk chairman') !== false || strpos($position, 'sk') !== false) {
            $organizedOfficials['sk_chairman'][] = $official;
        } elseif (strpos($position, 'secretary') !== false) {
            $organizedOfficials['secretary'][] = $official;
        } elseif (strpos($position, 'treasurer') !== false) {
            $organizedOfficials['treasurer'][] = $official;
        } else {
            $organizedOfficials['others'][] = $official;
        }
    }
} catch (Exception $e) {
    error_log("Error fetching officials: " . $e->getMessage());
    $organizedOfficials = [
        'captain' => [],
        'kagawad' => [],
        'sk_chairman' => [],
        'secretary' => [],
        'treasurer' => [],
        'others' => []
    ];
}

// Centralized function to get official image or default avatar
// This ensures both pages use EXACTLY the same image resolution logic
function getOfficialImage($official) {
    if (!empty($official['image'])) {
        // Clean the image filename
        $imageName = trim($official['image']);
        
        // Try different possible paths in order of preference
        $possiblePaths = [
            '../uploads/officials/' . $imageName,
            '../uploads/officials/' . basename($imageName),
            '../uploads/' . $imageName
        ];
        
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }
        
        // If file doesn't exist but we have an image name, still try to display it
        // The browser will handle the 404 if the file truly doesn't exist
        return '../uploads/officials/' . $imageName;
    }
    return '../uploads/default-avatar.svg'; // Default avatar
}

// Debug function to log image resolution for consistency checking
function debugImageResolution($official, $pageName) {
    $imagePath = getOfficialImage($official);
    $exists = file_exists($imagePath) ? 'EXISTS' : 'NOT_FOUND';
    error_log("[$pageName] Official: {$official['fullname']}, Image: {$official['image']}, Resolved: $imagePath, Status: $exists");
    return $imagePath;
}
?>
