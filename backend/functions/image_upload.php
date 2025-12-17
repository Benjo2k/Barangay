<?php
/**
 * Image Upload Handler for Announcements
 * Handles secure image uploads with validation and resizing
 */

class ImageUploadHandler {
    private $uploadDir;
    private $thumbnailDir;
    private $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    private $maxFileSize = 5 * 1024 * 1024; // 5MB
    private $maxWidth = 1920;
    private $maxHeight = 1080;
    private $thumbnailWidth = 400;
    private $thumbnailHeight = 300;

    public function __construct() {
        $this->uploadDir = dirname(__DIR__, 2) . '/uploads/announcements/';
        $this->thumbnailDir = $this->uploadDir . 'thumbnails/';
        
        // Create directories if they don't exist
        $this->createDirectories();
    }

    private function createDirectories() {
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
        if (!is_dir($this->thumbnailDir)) {
            mkdir($this->thumbnailDir, 0755, true);
        }
        
        // Create .htaccess for security
        $htaccessContent = "# Prevent PHP execution in upload directory\n";
        $htaccessContent .= "php_flag engine off\n";
        $htaccessContent .= "AddType text/plain .php .php3 .phtml .pht\n";
        
        if (!file_exists($this->uploadDir . '.htaccess')) {
            file_put_contents($this->uploadDir . '.htaccess', $htaccessContent);
        }
    }

    /**
     * Upload and process announcement image
     * @param array $file $_FILES array element
     * @param string $prefix Optional filename prefix
     * @return array Result with success status and filename/error
     */
    public function uploadAnnouncementImage($file, $prefix = 'announcement') {
        try {
            // Validate file upload
            $validation = $this->validateUpload($file);
            if (!$validation['success']) {
                return $validation;
            }

            // Generate unique filename
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $extension;
            $filepath = $this->uploadDir . $filename;
            $thumbnailPath = $this->thumbnailDir . $filename;

            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                return ['success' => false, 'error' => 'Failed to move uploaded file'];
            }

            // Process image (resize if needed)
            $processResult = $this->processImage($filepath, $thumbnailPath);
            if (!$processResult['success']) {
                unlink($filepath); // Clean up on failure
                return $processResult;
            }

            return [
                'success' => true,
                'filename' => $filename,
                'filepath' => $filepath,
                'thumbnail' => !empty($processResult['thumbnail_created']) ? $filename : null,
                'size' => filesize($filepath),
                'dimensions' => $processResult['dimensions'],
                'processing_warning' => $processResult['warning'] ?? null,
                'thumbnail_created' => !empty($processResult['thumbnail_created'])
            ];

        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Upload failed: ' . $e->getMessage()];
        }
    }

    /**
     * Validate file upload
     */
    private function validateUpload($file) {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors = [
                UPLOAD_ERR_INI_SIZE => 'File too large (server limit)',
                UPLOAD_ERR_FORM_SIZE => 'File too large (form limit)',
                UPLOAD_ERR_PARTIAL => 'File upload incomplete',
                UPLOAD_ERR_NO_FILE => 'No file uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'No temporary directory',
                UPLOAD_ERR_CANT_WRITE => 'Cannot write to disk',
                UPLOAD_ERR_EXTENSION => 'Upload stopped by extension'
            ];
            return ['success' => false, 'error' => $errors[$file['error']] ?? 'Unknown upload error'];
        }

        // Check file size
        if ($file['size'] > $this->maxFileSize) {
            return ['success' => false, 'error' => 'File too large. Maximum size: ' . ($this->maxFileSize / 1024 / 1024) . 'MB'];
        }

        // Check file type
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowedTypes)) {
            return ['success' => false, 'error' => 'Invalid file type. Allowed: ' . implode(', ', $this->allowedTypes)];
        }

        // Verify it's actually an image
        $imageInfo = getimagesize($file['tmp_name']);
        if ($imageInfo === false) {
            return ['success' => false, 'error' => 'File is not a valid image'];
        }

        return ['success' => true];
    }

    /**
     * Process image (resize and create thumbnail)
     */
    private function processImage($filepath, $thumbnailPath) {
        try {
            $imageInfo = getimagesize($filepath);
            if ($imageInfo === false) {
                return ['success' => false, 'error' => 'Invalid image file'];
            }

            $width = $imageInfo[0];
            $height = $imageInfo[1];
            $type = $imageInfo[2];

            if (!$this->canProcessImageType($type)) {
                return [
                    'success' => true,
                    'dimensions' => ['width' => $width, 'height' => $height],
                    'thumbnail_created' => false,
                    'warning' => 'Image processing skipped because the GD extension or required handlers are not available.'
                ];
            }

            switch ($type) {
                case IMAGETYPE_JPEG:
                    $sourceFunc = 'imagecreatefromjpeg';
                    break;
                case IMAGETYPE_PNG:
                    $sourceFunc = 'imagecreatefrompng';
                    break;
                case IMAGETYPE_GIF:
                    $sourceFunc = 'imagecreatefromgif';
                    break;
                case IMAGETYPE_WEBP:
                    $sourceFunc = 'imagecreatefromwebp';
                    break;
                default:
                    return [
                        'success' => true,
                        'dimensions' => ['width' => $width, 'height' => $height],
                        'thumbnail_created' => false,
                        'warning' => 'Unsupported image type for processing; original file stored without resizing.'
                    ];
            }

            if (!function_exists($sourceFunc)) {
                return [
                    'success' => true,
                    'dimensions' => ['width' => $width, 'height' => $height],
                    'thumbnail_created' => false,
                    'warning' => 'Required image processing function is unavailable; original file stored without resizing.'
                ];
            }

            $source = $sourceFunc($filepath);

            if (!$source) {
                return ['success' => false, 'error' => 'Failed to create image resource'];
            }

            // Resize main image if too large
            if ($width > $this->maxWidth || $height > $this->maxHeight) {
                $resized = $this->resizeImage($source, $width, $height, $this->maxWidth, $this->maxHeight);
                $this->saveImage($resized, $filepath, $type);
                imagedestroy($resized);
                
                // Update dimensions
                $imageInfo = getimagesize($filepath);
                $width = $imageInfo[0];
                $height = $imageInfo[1];
            }

            // Create thumbnail
            $thumbnail = $this->resizeImage($source, $width, $height, $this->thumbnailWidth, $this->thumbnailHeight);
            $this->saveImage($thumbnail, $thumbnailPath, $type);
            imagedestroy($thumbnail);
            imagedestroy($source);

            return [
                'success' => true,
                'dimensions' => ['width' => $width, 'height' => $height],
                'thumbnail_created' => true
            ];

        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Image processing failed: ' . $e->getMessage()];
        }
    }

    /**
     * Resize image maintaining aspect ratio
     */
    private function resizeImage($source, $originalWidth, $originalHeight, $maxWidth, $maxHeight) {
        $ratio = min($maxWidth / $originalWidth, $maxHeight / $originalHeight);
        $newWidth = round($originalWidth * $ratio);
        $newHeight = round($originalHeight * $ratio);

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preserve transparency for PNG and GIF
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        
        imagecopyresampled(
            $resized, $source,
            0, 0, 0, 0,
            $newWidth, $newHeight,
            $originalWidth, $originalHeight
        );

        return $resized;
    }

    /**
     * Save image based on type
     */
    private function saveImage($image, $filepath, $type) {
        switch ($type) {
            case IMAGETYPE_JPEG:
                imagejpeg($image, $filepath, 90);
                break;
            case IMAGETYPE_PNG:
                imagepng($image, $filepath, 9);
                break;
            case IMAGETYPE_GIF:
                imagegif($image, $filepath);
                break;
            case IMAGETYPE_WEBP:
                imagewebp($image, $filepath, 90);
                break;
        }
    }

    /**
     * Determine if the current environment can process the given image type.
     */
    private function canProcessImageType($type) {
        if (!extension_loaded('gd')) {
            return false;
        }

        $map = [
            IMAGETYPE_JPEG => 'imagecreatefromjpeg',
            IMAGETYPE_PNG => 'imagecreatefrompng',
            IMAGETYPE_GIF => 'imagecreatefromgif',
            IMAGETYPE_WEBP => 'imagecreatefromwebp'
        ];

        return isset($map[$type]) && function_exists($map[$type]);
    }

    /**
     * Delete announcement image and thumbnail
     */
    public function deleteAnnouncementImage($filename) {
        if (empty($filename)) return true;

        $filepath = $this->uploadDir . $filename;
        $thumbnailPath = $this->thumbnailDir . $filename;

        $success = true;
        if (file_exists($filepath)) {
            $success = unlink($filepath);
        }
        if (file_exists($thumbnailPath)) {
            $success = unlink($thumbnailPath) && $success;
        }

        return $success;
    }

    /**
     * Get image URL for display
     */
    public function getImageUrl($filename, $thumbnail = false) {
        if (empty($filename)) return null;
        
        $baseUrl = '/Barangay%20system/uploads/announcements/';
        if ($thumbnail) {
            $baseUrl .= 'thumbnails/';
        }
        
        return $baseUrl . $filename;
    }

    /**
     * Check if image file exists
     */
    public function imageExists($filename, $thumbnail = false) {
        if (empty($filename)) return false;
        
        $dir = $thumbnail ? $this->thumbnailDir : $this->uploadDir;
        return file_exists($dir . $filename);
    }
}
?>
