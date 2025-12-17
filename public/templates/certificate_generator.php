<?php
/**
 * Certificate Generator Utility
 * Handles generation of all certificate types using static templates
 */

class CertificateGenerator {
    
    /**
     * Generate certificate HTML
     */
    public static function generate($type, $data) {
        // Include the appropriate template
        $templateFile = __DIR__ . "/{$type}.php";
        
        if (!file_exists($templateFile)) {
            throw new Exception("Template not found for certificate type: {$type}");
        }
        
        require_once $templateFile;
        
        // Get template content and styles
        switch ($type) {
            case 'clearance':
                $html = getClearanceTemplate($data);
                $styles = getClearanceStyles();
                break;
                
            case 'permit':
                $html = getPermitTemplate($data);
                $styles = getPermitStyles();
                break;
                
            case 'indigency':
                $html = getIndigencyTemplate($data);
                $styles = getIndigencyStyles();
                break;
                
            default:
                throw new Exception("Unknown certificate type: {$type}");
        }
        
        // Combine styles and HTML
        return $styles . $html;
    }
    
    /**
     * Generate PDF certificate (requires dompdf or similar)
     */
    public static function generatePDF($type, $data, $filename = null) {
        $html = self::generate($type, $data);
        
        // If you have dompdf installed, uncomment this:
        /*
        require_once '../vendor/autoload.php';
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        if ($filename) {
            file_put_contents($filename, $dompdf->output());
        } else {
            $dompdf->stream("certificate_{$type}.pdf");
        }
        */
        
        // For now, return HTML for browser printing
        return $html;
    }
    
    /**
     * Validate required data for certificate type
     */
    public static function validateData($type, $data) {
        $required = [];
        
        switch ($type) {
            case 'clearance':
            case 'indigency':
                $required = ['full_name', 'age', 'civil_status', 'purpose', 'date'];
                break;
                
            case 'permit':
                $required = ['business_name', 'owner_name', 'business_type', 'business_address', 'date'];
                break;
        }
        
        $missing = [];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $missing[] = $field;
            }
        }
        
        if (!empty($missing)) {
            throw new Exception("Missing required fields: " . implode(', ', $missing));
        }
        
        return true;
    }
    
    /**
     * Get available certificate types
     */
    public static function getAvailableTypes() {
        return [
            'clearance' => 'Barangay Clearance',
            'permit' => 'Business Permit',
            'indigency' => 'Certificate of Indigency'
        ];
    }
}
?>
