<?php

class FileUpload {
    private static $uploadDirectory = null;
    private static $maxFileSize = 5 * 1024 * 1024; // 5MB
    private static $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    private static $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    
    private static function getUploadDirectory($type = 'residents') {
        // Get the absolute path to the uploads directory
        $baseDir = dirname(dirname(__DIR__)); // Go up to project root
        return $baseDir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR;
    }

    public static function uploadImage($file, $type = 'residents') {
        try {
            // Validate file
            $validation = self::validateFile($file);
            if (!$validation['success']) {
                return $validation;
            }

            // Create upload directory if it doesn't exist
            $uploadPath = self::getUploadDirectory($type);
            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $prefix = str_replace('s', '', $type); // 'residents' -> 'resident', 'officials' -> 'official'
            $filename = time() . '_' . uniqid() . '_' . $prefix . '.' . strtolower($extension);
            $fullPath = $uploadPath . $filename;

            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $fullPath)) {
                return [
                    'success' => true,
                    'message' => 'File uploaded successfully',
                    'filename' => $filename,
                    'path' => 'uploads/' . $type . '/' . $filename
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to move uploaded file'
                ];
            }

        } catch (Exception $e) {
            error_log("File upload error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred during file upload'
            ];
        }
    }

    public static function validateFile($file) {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [
                'success' => false,
                'message' => self::getUploadErrorMessage($file['error'])
            ];
        }

        // Check file size
        if ($file['size'] > self::$maxFileSize) {
            return [
                'success' => false,
                'message' => 'File size exceeds 5MB limit'
            ];
        }

        // Check file type
        if (!in_array($file['type'], self::$allowedTypes)) {
            return [
                'success' => false,
                'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed'
            ];
        }

        // Check file extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::$allowedExtensions)) {
            return [
                'success' => false,
                'message' => 'Invalid file extension'
            ];
        }

        // Additional security check - verify it's actually an image
        $imageInfo = getimagesize($file['tmp_name']);
        if ($imageInfo === false) {
            return [
                'success' => false,
                'message' => 'File is not a valid image'
            ];
        }

        return [
            'success' => true,
            'message' => 'File validation passed'
        ];
    }

    public static function deleteFile($filePath) {
        if (empty($filePath)) {
            return true; // Nothing to delete
        }

        // Construct absolute path
        $baseDir = dirname(dirname(__DIR__)); // Go up to project root
        $fullPath = $baseDir . DIRECTORY_SEPARATOR . $filePath;
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        
        return true; // File doesn't exist, consider it deleted
    }

    private static function getUploadErrorMessage($errorCode) {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
                return 'File exceeds the maximum allowed size';
            case UPLOAD_ERR_FORM_SIZE:
                return 'File exceeds the maximum allowed size';
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'File upload stopped by extension';
            default:
                return 'Unknown upload error';
        }
    }
}

?>