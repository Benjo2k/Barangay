<?php
require_once '../../../backend/db.php';
require_once '../../../backend/utils/Response.php';

try {
    // Temporary: Add missing columns to barangay_officials table
    try {
        $pdo->exec("ALTER TABLE barangay_officials ADD COLUMN term VARCHAR(50) DEFAULT NULL");
    } catch (Exception $e) {
        // Column might already exist
    }
    try {
        $pdo->exec("ALTER TABLE barangay_officials ADD COLUMN position_description VARCHAR(255) DEFAULT NULL");
    } catch (Exception $e) {
        // Column might already exist
    }

    // Get all counts in a single query if possible, or separate queries
    $stats = [];

    // Residents count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM resident_information WHERE Status = 'Active'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['residents'] = (int)$result['count'];

    // Officials count - let's also get some sample data for debugging
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM barangay_officials WHERE is_archived = 0");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['officials'] = (int)$result['count'];

    // Debug: Get first few officials to see what's in the table
    $debugStmt = $pdo->query("SELECT id, fullname, position, term, position_description FROM barangay_officials LIMIT 3");
    $debugResult = $debugStmt->fetchAll(PDO::FETCH_ASSOC);
    $stats['debug_officials'] = $debugResult;

    // Blotter records count
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM blotters");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['blotter'] = isset($result['count']) ? (int)$result['count'] : 0;
    } catch (Exception $e) {
        $stats['blotter'] = 0; // fall back gracefully
    }

    // Certificates count from request table
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM request");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['certificates'] = isset($result['count']) ? (int)$result['count'] : 0;
    } catch (Exception $e) {
        $stats['certificates'] = 0; // fall back gracefully
    }

    // User accounts count
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM user_accounts");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['users'] = isset($result['count']) ? (int)$result['count'] : 0;
    } catch (Exception $e) {
        $stats['users'] = 0; // fall back gracefully
    }

    Response::success('Dashboard stats retrieved successfully', $stats);
} catch (Exception $e) {
    Response::error('Failed to retrieve dashboard stats', 500);
}
?>
