<?php
/**
 * Simple Validator Class
 */
class Validator {
    
    public static function required($value, $fieldName = 'Field') {
        if (empty(trim($value))) {
            return "$fieldName is required";
        }
        return null;
    }
    
    public static function email($email) {
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Invalid email format";
        }
        return null;
    }
    
    public static function validateResident($data) {
        $errors = [];
        
        // Required fields with null coalescing
        if ($error = self::required($data['firstname'] ?? '', 'First name')) {
            $errors['firstname'] = $error;
        }
        
        if ($error = self::required($data['lastname'] ?? '', 'Last name')) {
            $errors['lastname'] = $error;
        }
        
        if ($error = self::required($data['sex'] ?? '', 'Gender')) {
            $errors['sex'] = $error;
        }
        
        if ($error = self::required($data['birthdate'] ?? '', 'Birth date')) {
            $errors['birthdate'] = $error;
        }
        
        if ($error = self::required($data['citizenship'] ?? '', 'Citizenship')) {
            $errors['citizenship'] = $error;
        }
        
        if ($error = self::required($data['civil_status'] ?? '', 'Civil status')) {
            $errors['civil_status'] = $error;
        }
        
        if ($error = self::required($data['purok_name'] ?? '', 'Purok')) {
            $errors['purok_name'] = $error;
        }
        
        if ($error = self::required($data['mobile_number'] ?? '', 'Mobile number')) {
            $errors['mobile_number'] = $error;
        }
        
        // Mobile number validation (if provided)
        if (!empty($data['mobile_number'] ?? '')) {
            $mobile = preg_replace('/[^0-9]/', '', $data['mobile_number']);
            if (strlen($mobile) < 10 || strlen($mobile) > 11) {
                $errors['mobile_number'] = 'Mobile number must be 10-11 digits';
            }
        }
        
        // Email validation
        if (!empty($data['email'] ?? '')) {
            if ($error = self::email($data['email'])) {
                $errors['email'] = $error;
            }
        }

        return $errors;
    }

    public static function validateRequired($data, $requiredFields) {
        $errors = [];

        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    public static function validateDate($value, $fieldName = 'Date') {
        if ($value === null || $value === '') {
            return null;
        }

        $date = DateTime::createFromFormat('Y-m-d', $value);
        $isValid = $date && $date->format('Y-m-d') === $value;
        if (!$isValid) {
            return "$fieldName must be a valid date (YYYY-MM-DD)";
        }

        return null;
    }

    /**
     * Validate resident data with comprehensive duplicate checking
     */
    public static function validateResidentWithDuplicates($data, $residentModel, $excludeId = null) {
        // First run basic validation
        $errors = self::validateResident($data);
        
        // If basic validation passes, check for duplicates
        if (empty($errors) && $residentModel && method_exists($residentModel, 'checkDuplicates')) {
            $duplicates = $residentModel->checkDuplicates($data, $excludeId);
            
            foreach ($duplicates as $field => $duplicate) {
                $errors[$field] = $duplicate['message'];
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'duplicates' => $duplicates ?? []
        ];
    }

    /**
     * Find similar residents for duplicate warning
     */
    public static function findSimilarResidents($data, $residentModel, $excludeId = null) {
        if (!$residentModel || !method_exists($residentModel, 'findSimilarResidents')) {
            return [];
        }
        
        if (empty($data['firstname']) || empty($data['lastname']) || empty($data['birthdate'])) {
            return [];
        }
        
        return $residentModel->findSimilarResidents(
            $data['firstname'], 
            $data['lastname'], 
            $data['birthdate'], 
            $excludeId
        );
    }
}
?>
