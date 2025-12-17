<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['resident_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$page_title = "My Applications - Barangay Maestrang Kikay";
$additional_css = ['assets/css/my-applications.css'];
include 'includes/header.php';
?>

<main class="main-content">
    <div class="applications-container">
            <section class="page-header">
                <div class="page-header-info">
                    <p class="page-eyebrow">Resident Portal</p>
                    <h1>My Certificate Applications</h1>
                    <p>Keep an eye on every request you submit to the barangay office.</p>
                </div>
                <div class="header-actions">
                    <a href="e-certificates.php" class="action-btn primary">
                        <i class="fas fa-plus-circle"></i>
                        New Application
                    </a>
                    <a href="profile.php" class="action-btn outline">
                        <i class="fas fa-user-check"></i>
                        Update Profile
                    </a>
                </div>
            </section>

            <section class="stats-panel" id="statsGrid">
                <div class="stat-card">
                    <p>Total Applications</p>
                    <h3 id="totalApplications">0</h3>
                </div>
                <div class="stat-card">
                    <p>Pending</p>
                    <h3 id="pendingApplications">0</h3>
                </div>
                <div class="stat-card">
                    <p>Approved</p>
                    <h3 id="approvedApplications">0</h3>
                </div>
                <div class="stat-card">
                    <p>Completed</p>
                    <h3 id="completedApplications">0</h3>
                </div>
            </section>

            <section class="filters-panel">
                <div class="filters-row">
                    <div class="search-box simple">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search by purpose or handler...">
                    </div>
                    <div class="filters-group">
                        <select id="statusFilter" class="filter-select">
                            <option value="">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="declined">Declined</option>
                            <option value="completed">Completed</option>
                        </select>
                        <select id="typeFilter" class="filter-select">
                            <option value="">All Types</option>
                            <option value="clearance">Barangay Clearance</option>
                            <option value="permit">Business Permit</option>
                            <option value="indigency">Certificate of Indigency</option>
                        </select>
                    </div>
                </div>
            </section>

            <section class="applications-section">
                <div class="section-header">
                    <div>
                        <p class="section-eyebrow">Application History</p>
                        <h2>Your Applications</h2>
                        <p class="section-description">Monitor the progress of each certificate request.</p>
                    </div>
                    <a href="e-certificates.php" class="action-btn ghost">
                        <i class="fas fa-plus"></i>
                        New Application
                    </a>
                </div>

                <div id="loadingState" class="loading-state">
                    <div class="loading-spinner"></div>
                    <p>Loading your applications...</p>
                </div>

                <div id="applicationsGrid" class="applications-grid" style="display: none;">
                    <!-- Applications will be loaded here -->
                </div>

                <div id="emptyState" class="empty-state" style="display: none;">
                    <div class="empty-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h3>No Applications Found</h3>
                    <p>You haven't submitted any certificate applications yet.</p>
                    <a href="e-certificates.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Submit Your First Application
                    </a>
                </div>

                <div id="paginationContainer" class="pagination-container" style="display: none;">
                    <div class="pagination-info">
                        <span id="paginationInfo">Showing 0 of 0 applications</span>
                    </div>
                    <div class="pagination-controls" id="paginationControls">
                        <!-- Pagination buttons will be generated here -->
                    </div>
                </div>
            </section>
    </div>

    <!-- Application Details Modal -->
    <div id="applicationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Application Details</h3>
                <button class="modal-close" onclick="closeApplicationModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="modalBody">
                <!-- Application details will be loaded here -->
            </div>
        </div>
    </div>
</main>

<?php 
$additional_js = ['assets/js/my-applications.js'];
include 'includes/footer.php'; 
?>
