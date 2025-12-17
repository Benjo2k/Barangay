<?php
/**
 * Admin Footer Component
 * 
 * This file provides the closing HTML structure for admin pages
 * and includes any necessary JavaScript for the admin interface.
 */
?>

    </div> <!-- End content-wrapper -->
</div> <!-- End main-content -->

<!-- Mobile Navigation Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const mobileNavToggle = document.getElementById('mobileNavToggle');
    const sidebar = document.getElementById('sidebar');
    const mobileNavOverlay = document.getElementById('mobileNavOverlay');
    
    if (mobileNavToggle) {
        mobileNavToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            mobileNavOverlay.classList.toggle('active');
        });
    }
    
    if (mobileNavOverlay) {
        mobileNavOverlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            mobileNavOverlay.classList.remove('active');
        });
    }
});
</script>

</body>
</html>
