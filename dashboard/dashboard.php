<?php
require_once '../backend/session_check.php';

// Set current page for sidebar
$current_page = 'dashboard';

// Set header variables
$page_icon = 'fa-chart-bar';
$page_title = 'Dashboard';

// Additional CSS for dashboard-specific styles
$additional_css = ['assets/css/dashboard-custom.css'];

// Include admin header
include '../frontend/components/admin_header.php';
?>
            <!-- Dashboard Content -->
            <div class="dashboard-container">
                <!-- Statistics Cards Row -->
                <div class="stats-row">
                    <a href="../frontend/residence.php" class="stat-card total clickable">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number" id="residents-count">-</div>
                            <div class="stat-label">Total Residents</div>
                            <div class="stat-change" id="residents-change">+0 this month</div>
                        </div>
                    </a>
                    
                    <a href="../frontend/officials.php" class="stat-card officials clickable">
                        <div class="stat-icon">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number" id="officials-count">-</div>
                            <div class="stat-label">Barangay Officials</div>
                            <div class="stat-change">Active positions</div>
                        </div>
                    </a>
                    
                    <a href="../frontend/certificates.php" class="stat-card certificates clickable">
                        <div class="stat-icon">
                            <i class="fas fa-certificate"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number" id="certificates-count">-</div>
                            <div class="stat-label">Certificates Issued</div>
                            <div class="stat-change" id="certificates-change">+0 this month</div>
                        </div>
                    </a>
                    
                    <a href="../frontend/blotter.php" class="stat-card blotter clickable">
                        <div class="stat-icon">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number" id="blotter-count">-</div>
                            <div class="stat-label">Blotter Records</div>
                            <div class="stat-change" id="blotter-change">+0 this month</div>
                        </div>
                    </a>
                    
                    <a href="../frontend/user_management.php" class="stat-card users clickable">
                        <div class="stat-icon">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number" id="users-count">-</div>
                            <div class="stat-label">Total Users</div>
                            <div class="stat-change" id="users-change">Registered accounts</div>
                        </div>
                    </a>
                </div>

                <!-- Charts and Analytics Row -->
                <div class="charts-row">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Monthly Statistics</h3>
                            <div class="chart-controls">
                                <select id="chart-period" class="chart-select">
                                    <option value="6">Last 6 months</option>
                                    <option value="12" selected>Last 12 months</option>
                                </select>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Population Distribution</h3>
                        </div>
                        <div class="chart-container">
                            <canvas id="populationChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions and Recent Activity Row -->
                <div class="bottom-row">
                    <div class="quick-actions-card">
                        <div class="card-header">
                            <h3>Quick Actions</h3>
                        </div>
                        <div class="actions-grid">
                            <a href="../frontend/residence.php" class="action-item">
                                <div class="action-icon">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div class="action-text">
                                    <div class="action-title">Add Resident</div>
                                    <div class="action-desc">Register new resident</div>
                                </div>
                            </a>
                            
                            <a href="../frontend/officials.php" class="action-item">
                                <div class="action-icon">
                                    <i class="fas fa-user-tie"></i>
                                </div>
                                <div class="action-text">
                                    <div class="action-title">Manage Officials</div>
                                    <div class="action-desc">Add or update officials</div>
                                </div>
                            </a>
                            
                            <a href="../frontend/certificates.php" class="action-item">
                                <div class="action-icon">
                                    <i class="fas fa-certificate"></i>
                                </div>
                                <div class="action-text">
                                    <div class="action-title">Issue Certificate</div>
                                    <div class="action-desc">Generate documents</div>
                                </div>
                            </a>
                            
                            <a href="../frontend/blotter.php" class="action-item">
                                <div class="action-icon">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                                <div class="action-text">
                                    <div class="action-title">Blotter Record</div>
                                    <div class="action-desc">Add incident report</div>
                                </div>
                            </a>
                            
                            <a href="../frontend/household.php" class="action-item">
                                <div class="action-icon">
                                    <i class="fas fa-home"></i>
                                </div>
                                <div class="action-text">
                                    <div class="action-title">Households</div>
                                    <div class="action-desc">Manage household data</div>
                                </div>
                            </a>
                            
                            <a href="../frontend/user_management.php" class="action-item">
                                <div class="action-icon">
                                    <i class="fas fa-users-cog"></i>
                                </div>
                                <div class="action-text">
                                    <div class="action-title">User Accounts</div>
                                    <div class="action-desc">Manage user access</div>
                                </div>
                            </a>
                        </div>
                    </div>
                    
                    <div class="recent-activity-card">
                        <div class="card-header">
                            <h3>Recent Activity</h3>
                            <button class="refresh-btn" onclick="loadRecentActivity()">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                        <div class="activity-list" id="recent-activity">
                            <div class="loading-spinner">
                                <i class="fas fa-spinner fa-spin"></i>
                                <p>Loading recent activity...</p>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </div>

    <!-- Chart.js Library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../frontend/components/sidebar.js"></script>
    <script>
        let monthlyChart = null;
        let populationChart = null;

        document.addEventListener('DOMContentLoaded', function() {
            loadDashboardData();
            initializeCharts();
            
            // Chart period change handler
            document.getElementById('chart-period').addEventListener('change', function() {
                updateMonthlyChart();
            });
        });

        function loadDashboardData() {
            // Add loading class to stat numbers
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach(num => num.classList.add('loading'));

            console.log('Loading dashboard data...');

            // Load all stats in a single request
            fetch('../backend/api/dashboard/stats.php')
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('API response:', data);
                    // Remove loading class
                    statNumbers.forEach(num => num.classList.remove('loading'));

                    if (data.success) {
                        const stats = data.data;
                        console.log('Stats data:', stats);
                        document.getElementById('residents-count').textContent = stats.residents;
                        document.getElementById('officials-count').textContent = stats.officials;
                        document.getElementById('blotter-count').textContent = stats.blotter !== null ? stats.blotter : '0';
                        document.getElementById('certificates-count').textContent = stats.certificates !== null ? stats.certificates : '0';
                        document.getElementById('users-count').textContent = stats.users !== null ? stats.users : '0';
                    } else {
                        console.error('API returned error:', data.message);
                        // Fallback to 0
                        document.getElementById('residents-count').textContent = '0';
                        document.getElementById('officials-count').textContent = '0';
                        document.getElementById('blotter-count').textContent = '0';
                        document.getElementById('certificates-count').textContent = '0';
                        document.getElementById('users-count').textContent = '0';
                    }
                })
                .catch(error => {
                    console.error('Error loading dashboard stats:', error);
                    // Remove loading class
                    statNumbers.forEach(num => num.classList.remove('loading'));
                    // Fallback to 0
                    document.getElementById('residents-count').textContent = '0';
                    document.getElementById('officials-count').textContent = '0';
                    document.getElementById('blotter-count').textContent = '0';
                    document.getElementById('certificates-count').textContent = '0';
                    document.getElementById('users-count').textContent = '0';
                });

            // Load chart data and update change indicators
            loadChartData();
            
            // Load recent activity
            loadRecentActivity();
        }

        function loadChartData() {
            console.log('Loading chart data...');
            fetch('../backend/api/dashboard/chart_data.php')
                .then(response => {
                    console.log('Chart data response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('Chart data response:', data);
                    if (data.success) {
                        const chartData = data.data;
                        console.log('Chart data structure:', chartData);
                        
                        // Update change indicators with real data
                        if (chartData.changes) {
                            document.getElementById('residents-change').textContent = '+' + chartData.changes.residents + ' this month';
                            document.getElementById('certificates-change').textContent = '+' + chartData.changes.certificates + ' this month';
                            document.getElementById('blotter-change').textContent = '+' + chartData.changes.blotter + ' this month';
                        }
                        
                        // Update charts with real data
                        if (monthlyChart && chartData.monthly) {
                            console.log('Updating monthly chart with data:', chartData.monthly);
                            monthlyChart.data = chartData.monthly;
                            monthlyChart.update();
                        } else {
                            console.log('Monthly chart not ready or no data:', {
                                chartExists: !!monthlyChart,
                                hasData: !!chartData.monthly
                            });
                        }
                        
                        if (populationChart && chartData.population) {
                            console.log('Updating population chart with data:', chartData.population);
                            populationChart.data = chartData.population;
                            populationChart.update();
                        } else {
                            console.log('Population chart not ready or no data:', {
                                chartExists: !!populationChart,
                                hasData: !!chartData.population
                            });
                        }
                    } else {
                        console.error('Chart data API error:', data.message);
                    }
                })
                .catch(error => {
                    console.error('Error loading chart data:', error);
                });
        }

        function initializeCharts() {
            // Monthly Statistics Chart - Initialize with empty data
            const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
            monthlyChart = new Chart(monthlyCtx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: []
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: '#e9ecef'
                            }
                        },
                        x: {
                            grid: {
                                color: '#e9ecef'
                            }
                        }
                    }
                }
            });

            // Population Distribution Chart - Initialize with empty data
            const populationCtx = document.getElementById('populationChart').getContext('2d');
            populationChart = new Chart(populationCtx, {
                type: 'doughnut',
                data: {
                    labels: [],
                    datasets: []
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        }
                    }
                }
            });
        }

        function updateMonthlyChart() {
            const period = document.getElementById('chart-period').value;
            console.log('Updating chart for period:', period);
            
            // Fetch updated chart data for the selected period
            fetch(`../backend/api/dashboard/chart_data.php?period=${period}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && monthlyChart && data.data.monthly) {
                        monthlyChart.data = data.data.monthly;
                        monthlyChart.update();
                    }
                })
                .catch(error => {
                    console.error('Error updating chart:', error);
                });
        }


        function loadRecentActivity() {
            const activityList = document.getElementById('recent-activity');
            
            // Show loading spinner
            activityList.innerHTML = `
                <div class="loading-spinner">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Loading recent activity...</p>
                </div>
            `;
            
            // Fetch real activity data
            fetch('../backend/api/dashboard/recent_activity.php?limit=5')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        const activities = data.data;
                        
                        if (activities.length > 0) {
                            activityList.innerHTML = activities.map(activity => `
                                <div class="activity-item ${activity.type}">
                                    <div class="activity-icon">
                                        <i class="fas ${activity.icon}"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title">${activity.action}</div>
                                        <div class="activity-details">${activity.details}</div>
                                    </div>
                                    <div class="activity-time">${activity.time}</div>
                                </div>
                            `).join('');
                        } else {
                            activityList.innerHTML = `
                                <div class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <p>No recent activity found</p>
                                </div>
                            `;
                        }
                    } else {
                        console.error('Recent activity API error:', data.message);
                        activityList.innerHTML = `
                            <div class="empty-state">
                                <i class="fas fa-exclamation-triangle"></i>
                                <p>Failed to load recent activity</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error loading recent activity:', error);
                    activityList.innerHTML = `
                        <div class="empty-state">
                            <i class="fas fa-exclamation-triangle"></i>
                            <p>Failed to load recent activity</p>
                        </div>
                    `;
                });
        }
    </script>
</body>
</html>
