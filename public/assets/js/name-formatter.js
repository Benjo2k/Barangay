/**
 * Name Formatter Utility
 * Automatically capitalizes the first letter of names and handles proper formatting
 */

// Function to capitalize first letter of each word in a name
function capitalizeNames(input) {
    if (!input || typeof input !== 'string') return input;
    
    return input
        .toLowerCase()
        .split(' ')
        .map(word => {
            if (word.length === 0) return word;
            return word.charAt(0).toUpperCase() + word.slice(1);
        })
        .join(' ')
        .trim();
}

// Function to format name input fields
function formatNameInput(inputElement) {
    if (!inputElement) return;
    
    const cursorPosition = inputElement.selectionStart;
    const originalValue = inputElement.value;
    const formattedValue = capitalizeNames(originalValue);
    
    if (originalValue !== formattedValue) {
        inputElement.value = formattedValue;
        
        // Restore cursor position
        const newCursorPosition = Math.min(cursorPosition, formattedValue.length);
        inputElement.setSelectionRange(newCursorPosition, newCursorPosition);
    }
}

// Function to apply name formatting to specific input fields
function applyNameFormatting(selector) {
    const inputs = document.querySelectorAll(selector);
    
    inputs.forEach(input => {
        // Format on blur (when user leaves the field)
        input.addEventListener('blur', function() {
            formatNameInput(this);
        });
        
        // Also format on input with debounce to avoid interfering with typing
        let timeout;
        input.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                formatNameInput(this);
            }, 500); // Wait 500ms after user stops typing
        });
    });
}

// Auto-initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Apply to common name field selectors
    const nameSelectors = [
        'input[name="firstname"]',
        'input[name="lastname"]',
        'input[name="middlename"]',
        'input[name="first_name"]',
        'input[name="last_name"]',
        'input[name="middle_name"]',
        'input[id="firstname"]',
        'input[id="lastname"]',
        'input[id="middlename"]',
        'input[id="first_name"]',
        'input[id="last_name"]',
        'input[id="middle_name"]',
        '.name-input',
        '.firstname-input',
        '.lastname-input'
    ];
    
    nameSelectors.forEach(selector => {
        applyNameFormatting(selector);
    });
});

// Export functions for manual use
window.capitalizeNames = capitalizeNames;
window.formatNameInput = formatNameInput;
window.applyNameFormatting = applyNameFormatting;
