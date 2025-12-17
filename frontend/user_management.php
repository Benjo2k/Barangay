<?php
require_once '../backend/session_check.php';

$current_page = 'users';
$page_icon = 'fa-users';
$page_title = 'User Management';

include 'components/admin_header.php';
?>
            <div class="admin-card">
                <div class="card-body">
                    <div class="stats-section">
                        <div class="stats-grid">
                            <div class="stat-item pending">
                                <div class="stat-number" id="pendingUsersCount">0</div>
                                <div class="stat-label">Pending</div>
                            </div>
                            <div class="stat-item approved">
                                <div class="stat-number" id="activeUsersCount">0</div>
                                <div class="stat-label">Active</div>
                            </div>
                            <div class="stat-item declined">
                                <div class="stat-number" id="inactiveUsersCount">0</div>
                                <div class="stat-label">Inactive</div>
                            </div>
                            <div class="stat-item suspended">
                                <div class="stat-number" id="suspendedUsersCount">0</div>
                                <div class="stat-label">Suspended</div>
                            </div>
                            <div class="stat-item total">
                                <div class="stat-number" id="totalUsersCount">0</div>
                                <div class="stat-label">Total Users</div>
                            </div>
                        </div>
                    </div>

                    <div class="action-bar">
                        <div class="action-buttons">
                        </div>
                    </div>

                    <div class="search-filter-section">
                        <div class="search-filter-row">
                            <div class="filter-controls-left">
                                <select id="statusFilter" class="filter-select">
                                    <option value="">All Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="active">Active</option>
                                    <option value="suspended">Suspended</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                                <input type="date" id="registeredFrom" class="filter-select" placeholder="From">
                                <input type="date" id="registeredTo" class="filter-select" placeholder="To">
                                <button class="btn btn-secondary" id="resetFiltersBtn" type="button">
                                    <i class="fas fa-times"></i> Clear
                                </button>
                             </div>
                            <div class="search-controls-right">
                                <input type="text" id="searchInput" class="search-input" placeholder="Search users...">
                            </div>
                        </div>
                    </div>

                    <div class="content-section">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Resident</th>
                                        <th>Email</th>
                                        <th>Mobile</th>
                                        <th>Status</th>
                                        <th>Role</th>
                                        <th>Registered</th>
                                        <th>Last Login</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="usersTableBody">
                                    <tr>
                                        <td colspan="8" class="text-center">
                                            <div class="loading-spinner">
                                                <i class="fas fa-spinner fa-spin"></i> Loading users...
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="pagination-wrapper">
                            <div class="pagination-info" id="paginationInfo">
                                Showing 0-0 of 0 entries
                            </div>
                            <div class="pagination" id="pagination"></div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <div id="userModal" class="modal compact-modal modal-center" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">User Account Details</h5>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body" id="modalBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Close</button>
                <button type="button" class="btn btn-pink" id="saveUserBtn" onclick="saveUser()">Save Changes</button>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="assets/css/statistics.css">

    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="assets/js/pusher-integration.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/pusher-pages.js?v=<?php echo time(); ?>"></script>
    <script src="components/sidebar.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/user-management.js?v=<?php echo time(); ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                var navItems = document.querySelectorAll('.sidebar .nav-item');
                navItems.forEach(function(item) { item.classList.remove('active'); });
                var usersNav = document.querySelector('a[href*="user_management.php"]');
                if (usersNav) {
                    usersNav.classList.add('active');
                }
            }, 100);
            if (window.PusherPageConfigs) {
                window.PusherPageConfigs.initializePage('users');
            }
        });
    </script>
</body>
</html>
