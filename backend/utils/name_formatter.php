<?php
/**
 * Name Formatter Utility for PHP Backend
 * Handles proper capitalization of names on the server side
 */

/**
 * Capitalize the first letter of each word in a name
 * @param string $name The name to format
 * @return string The formatted name
 */
function capitalizeNames($name) {
    if (empty($name) || !is_string($name)) {
        return $name;
    }
    
    // Trim whitespace and convert to lowercase
    $name = trim($name);
    if (empty($name)) {
        return $name;
    }
    
    // Split by spaces and capitalize each word
    $words = explode(' ', strtolower($name));
    $capitalizedWords = array_map(function($word) {
        if (empty($word)) {
            return $word;
        }
        return ucfirst($word);
    }, $words);
    
    // Join back and clean up extra spaces
    return trim(implode(' ', $capitalizedWords));
}

/**
 * Format all name fields in an array
 * @param array $data Array containing name fields
 * @param array $nameFields Array of field names to format (default: common name fields)
 * @return array The array with formatted name fields
 */
function formatNameFields($data, $nameFields = ['firstname', 'lastname', 'middlename', 'first_name', 'last_name', 'middle_name', 'suffix']) {
    if (!is_array($data)) {
        return $data;
    }
    
    foreach ($nameFields as $field) {
        if (isset($data[$field])) {
            $data[$field] = capitalizeNames($data[$field]);
        }
    }
    
    return $data;
}

/**
 * Format a full name string (handles "First Middle Last" format)
 * @param string $fullName The full name to format
 * @return string The formatted full name
 */
function formatFullName($fullName) {
    return capitalizeNames($fullName);
}
?>
