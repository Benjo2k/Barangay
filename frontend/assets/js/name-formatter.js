/**
 * Name Formatting Utility Functions
 * Provides consistent name capitalization and formatting across the application
 */

/**
 * Capitalizes names properly (first letter of each word)
 * @param {string} input - The input string to capitalize
 * @returns {string} - The properly capitalized string
 */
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

/**
 * Formats a full name from individual parts
 * @param {string} firstName - First name
 * @param {string} middleName - Middle name (optional)
 * @param {string} lastName - Last name
 * @param {string} suffix - Suffix (optional)
 * @returns {string} - Formatted full name
 */
function formatFullName(firstName, middleName, lastName, suffix) {
    const parts = [
        capitalizeNames(firstName || ''),
        capitalizeNames(middleName || ''),
        capitalizeNames(lastName || ''),
        capitalizeNames(suffix || '')
    ].filter(part => part.trim() !== '');
    
    return parts.join(' ').trim();
}

/**
 * Capitalizes first letter of input (for form inputs)
 * @param {HTMLInputElement} input - The input element
 */
function capitalizeFirstLetter(input) {
    if (!input || typeof input.value !== 'string') return;
    
    const originalValue = input.value;
    const cursorPosition = input.selectionStart;
    const trailingSpacesMatch = originalValue.match(/\s+$/);
    const trailingSpaces = trailingSpacesMatch ? trailingSpacesMatch[0] : '';
    const formattedValue = capitalizeNames(originalValue);
    const newValue = trailingSpaces ? `${formattedValue}${trailingSpaces}` : formattedValue;
    
    if (originalValue !== newValue) {
        input.value = newValue;
        
        if (typeof cursorPosition === 'number') {
            const newCursorPosition = Math.min(cursorPosition, newValue.length);
            input.setSelectionRange(newCursorPosition, newCursorPosition);
        }
    }
}

// Make functions available globally
window.capitalizeNames = capitalizeNames;
window.formatFullName = formatFullName;
window.capitalizeFirstLetter = capitalizeFirstLetter;
