<?php

namespace App\Services;

/**
 * Image Upload Service
 * Xử lý upload ảnh với security features
 */
class ImageService
{
    private $name;
    private $tmp_name;
    private $size;
    private $type;
    public $new_name;
    protected $isTweet;
    private $error = null;

    // Allowed file extensions
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    // Allowed MIME types
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp'
    ];

    // Max file size (5MB)
    private const MAX_SIZE = 5 * 1024 * 1024;

    // Max image dimensions
    private const MAX_WIDTH = 4096;
    private const MAX_HEIGHT = 4096;

    /**
     * Constructor
     */
    public function __construct($img, $isTweet = null)
    {
        if (!isset($img['tmp_name']) || !is_uploaded_file($img['tmp_name'])) {
            $this->error = "No valid file uploaded";
            return;
        }

        $this->name = $this->sanitizeFileName($img['name']);
        $this->tmp_name = $img['tmp_name'];
        $this->size = $img['size'] ?? 0;
        $this->type = $img['type'] ?? '';

        // Validate the image
        if (!$this->validate()) {
            return;
        }

        // Generate unique filename
        $ext = $this->getExtension();
        $prefix = $isTweet !== null ? 'tweet-' : 'user-';
        $this->new_name = $prefix . uniqid() . '.' . $ext;
        $this->isTweet = ($isTweet !== null);
    }

    /**
     * Sanitize filename to prevent directory traversal
     */
    private function sanitizeFileName($filename)
    {
        // Remove any path information
        $filename = basename($filename);

        // Remove special characters except dots, hyphens, underscores
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);

        return $filename;
    }

    /**
     * Validate the uploaded file
     */
    private function validate()
    {
        // Check if file was uploaded
        if (!is_uploaded_file($this->tmp_name)) {
            $this->error = "Invalid file upload";
            return false;
        }

        // Check file size
        if ($this->size > self::MAX_SIZE) {
            $this->error = "File size exceeds maximum allowed size (5MB)";
            return false;
        }

        // Check file extension
        $ext = strtolower($this->getExtension());
        if (!in_array($ext, self::ALLOWED_EXTENSIONS)) {
            $this->error = "Invalid file type. Allowed: " . implode(', ', self::ALLOWED_EXTENSIONS);
            return false;
        }

        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $this->tmp_name);
        finfo_close($finfo);

        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES)) {
            $this->error = "Invalid file type detected";
            return false;
        }

        // Verify it's a real image
        if (!$this->isValidImage()) {
            $this->error = "File is not a valid image";
            return false;
        }

        // Check image dimensions
        $dimensions = getimagesize($this->tmp_name);
        if ($dimensions !== false) {
            if ($dimensions[0] > self::MAX_WIDTH || $dimensions[1] > self::MAX_HEIGHT) {
                $this->error = "Image dimensions too large (max: " . self::MAX_WIDTH . "x" . self::MAX_HEIGHT . ")";
                return false;
            }
        }

        return true;
    }

    /**
     * Verify the file is a valid image using getimagesize
     */
    private function isValidImage()
    {
        $imageInfo = @getimagesize($this->tmp_name);
        return $imageInfo !== false;
    }

    /**
     * Get file extension
     */
    private function getExtension()
    {
        return strtolower(pathinfo($this->name, PATHINFO_EXTENSION));
    }

    /**
     * Check if there's an error
     */
    public function hasError()
    {
        return $this->error !== null;
    }

    /**
     * Get error message
     */
    public function getError()
    {
        return $this->error;
    }

    /**
     * Upload the file
     */
    public function upload()
    {
        if ($this->hasError()) {
            return false;
        }

        $uploadDir = $this->isTweet ? PUBLIC_PATH . '/assets/images/tweets/' : PUBLIC_PATH . '/assets/images/users/';
        $destination = $uploadDir . $this->new_name;

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (!move_uploaded_file($this->tmp_name, $destination)) {
            $this->error = "Failed to move uploaded file";
            return false;
        }

        // Set proper permissions
        chmod($destination, 0644);

        return true;
    }

    /**
     * Delete an image file
     */
    public static function delete($filename, $type = 'user')
    {
        $dir = $type === 'tweet' ? PUBLIC_PATH . '/assets/images/tweets/' : PUBLIC_PATH . '/assets/images/users/';
        $filepath = $dir . $filename;

        if (file_exists($filepath) && is_file($filepath)) {
            // Validate the file is in the allowed directory
            $realPath = realpath($filepath);
            $allowedPath = realpath($dir);

            if ($realPath && strpos($realPath, $allowedPath) === 0) {
                @unlink($filepath);
                return true;
            }
        }

        return false;
    }

    /**
     * Get public URL for image
     */
    public static function getUrl($filename, $type = 'user')
    {
        $subdir = $type === 'tweet' ? 'tweets' : 'users';
        return '/assets/images/' . $subdir . '/' . $filename;
    }
}
