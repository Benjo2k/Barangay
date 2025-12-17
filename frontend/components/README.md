# Sidebar Component

This directory contains the reusable sidebar component for the Barangay Management Information System.

## Files

- `sidebar.php` - The main sidebar HTML component
- `sidebar.css` - Sidebar styles and responsive design
- `sidebar.js` - JavaScript functionality for mobile navigation

## Usage

### 1. Include the CSS file in your page head:
```html
<link rel="stylesheet" href="components/sidebar.css">
```

### 2. Set the current page variable and include the sidebar:
```php
<?php
// Set current page for active state highlighting
$current_page = 'dashboard'; // or 'officials', 'residence', 'certificates', 'blotter', 'health', 'settings'

// Include the sidebar
include 'components/sidebar.php';
?>
```

### 3. Include the JavaScript file before closing body tag:
```html
<script src="components/sidebar.js"></script>
```

### 4. Ensure your main content has the correct class:
```html
<div class="main-content">
    <!-- Your page content here -->
</div>
```

## Current Page Options

The `$current_page` variable accepts these values:
- `'dashboard'` - Dashboard page
- `'officials'` - Barangay Officials page  
- `'residence'` - Residence/Residents page
- `'certificates'` - Certificates page
- `'blotter'` - Blotter Records page
- `'health'` - Health Records page
- `'settings'` - Settings page

## Features

- **Responsive Design**: Automatically adapts to mobile screens
- **Mobile Navigation**: Hamburger menu for mobile devices
- **Active State**: Highlights the current page in navigation
- **Auto-Detection**: Automatically determines current page if not set
- **Cross-Platform**: Works from both `/dashboard/` and `/frontend/` directories

## Path Detection

The component now uses absolute paths from the web root for maximum reliability:
- All links use `/Barangay system/` as the base path
- This ensures navigation works correctly from any subdirectory
- Logo and assets also use absolute paths

**Example generated paths:**
- Dashboard: `/Barangay system/dashboard/dashboard.php`
- Officials: `/Barangay system/frontend/officials.php`
- Logo: `/Barangay system/uploads/logo.png`

## Mobile Features

- Mobile hamburger toggle button
- Overlay background when sidebar is open
- Automatic close on navigation item click
- Keyboard support (ESC key to close)
- Window resize handling

## ✅ Updated Pages

The following pages have been updated to use the sidebar component:

- **Dashboard** (`/dashboard/dashboard.php`) ✅
- **Officials** (`/frontend/officials.php`) ✅ 
- **Blotter** (`/frontend/blotter.php`) ✅
- **Certificates** (`/frontend/certificates.php`) ✅
- **Residents** (`/frontend/residence.php`) ✅ (Temporary)
- **Health Records** (`/frontend/health_management.php`) ✅ (Temporary)

### Navigation Updates:

- **"Residence" → "Residents"**: Updated navigation text and icon
- **Health Records**: Now points to dedicated health_management.php file
- **Consistent Icons**: Residents uses `fa-users`, Health uses `fa-heartbeat`

## Design Consistency

The sidebar component ensures consistent design across all pages:
- **Fixed icon sizes**: 20px container with 16px icons
- **Consistent spacing**: 14px padding with 48px minimum height
- **Uniform hover states**: Same transition effects everywhere
- **Mobile responsive**: Identical behavior on all devices