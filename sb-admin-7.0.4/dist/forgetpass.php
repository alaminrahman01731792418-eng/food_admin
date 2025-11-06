<?php
// database_server/connection.php - Include your database connection
// servic/navbar.php - Include your navbar

// Start session and database connection
session_start();

// Database connection (replace with your actual connection)
include('./database_server/connection.php');
include('./servic/navbar.php');

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add new request
    if (isset($_POST['add_request'])) {
        $email = $conn->real_escape_string($_POST['email']);
        $time = date('Y-m-d H:i:s');
        
        $sql = "INSERT INTO forget_password (email, time) VALUES ('$email', '$time')";
        if ($conn->query($sql) === TRUE) {
            $message = "New password reset request added successfully!";
            $success = true;
        } else {
            $message = "Error adding request: " . $conn->error;
            $success = false;
        }
    }
    
    // Update request
    if (isset($_POST['update_request'])) {
        $id = intval($_POST['id']);
        $email = $conn->real_escape_string($_POST['email']);
        $status = $conn->real_escape_string($_POST['status']);
        
        $sql = "UPDATE forget_password SET email='$email', status='$status' WHERE id=$id";
        if ($conn->query($sql) === TRUE) {
            $message = "Request updated successfully!";
            $success = true;
        } else {
            $message = "Error updating request: " . $conn->error;
            $success = false;
        }
    }
}

// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $sql = "DELETE FROM forget_password WHERE id = $delete_id";
    
    if ($conn->query($sql) === TRUE) {
        $message = "Request deleted successfully!";
        $success = true;
    } else {
        $message = "Error deleting request: " . $conn->error;
        $success = false;
    }
}

// Handle complete action
if (isset($_GET['complete_id'])) {
    $complete_id = intval($_GET['complete_id']);
    $sql = "UPDATE forget_password SET status='completed' WHERE id=$complete_id";
    
    if ($conn->query($sql) === TRUE) {
        $message = "Request marked as completed!";
        $success = true;
    } else {
        $message = "Error updating request: " . $conn->error;
        $success = false;
    }
}

// Fetch all requests
$sql = "SELECT * FROM forget_password ORDER BY time DESC";
$result = $conn->query($sql);

// Email content
$emailSubject = "Password Reset Request - Your Account";
$emailBody = "Dear User,\n\nWe have received your password reset request for your account.\n\nTo reset your password, please follow these steps:\n\n1. Click on the password reset link sent to your email\n2. Create a new strong password\n3. Login to your account with the new credentials\n\nIf you did not request this password reset, please contact our support team immediately.\n\nBest regards,\nSupport Team";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Requests Management</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            overflow: hidden;
            margin: 15px;
        }
        .table-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
        }
        .status-completed {
            background-color: #d4edda;
            color: #155724;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
        }
        .status-expired {
            background-color: #f8d7da;
            color: #721c24;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
        }
        .action-buttons .btn {
            margin: 2px;
            border-radius: 6px;
            font-size: 0.75em;
        }
        .table th {
            background-color: #f8f9fa;
            color: #495057;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
            white-space: nowrap;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
            transition: background-color 0.3s ease;
        }
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .request-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 8px;
            font-size: 0.9em;
        }
        .search-box {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }
        
        /* Email link styling */
        .email-link {
            color: #0d6efd;
            text-decoration: none;
            cursor: pointer;
            transition: color 0.2s ease;
        }
        .email-link:hover {
            color: #0a58ca;
            text-decoration: underline;
        }
        
        /* Mobile Responsive Styles */
        @media (max-width: 768px) {
            .table-container {
                margin: 10px;
                border-radius: 8px;
            }
            .table-header {
                padding: 15px;
            }
            .table-header h2 {
                font-size: 1.3rem;
            }
            .table th, .table td {
                padding: 8px 6px;
                font-size: 0.85rem;
            }
            .request-avatar {
                width: 30px;
                height: 30px;
                font-size: 0.8em;
            }
            .action-buttons .btn {
                padding: 4px 6px;
                font-size: 0.7em;
            }
            .status-pending, .status-completed, .status-expired {
                font-size: 0.75em;
                padding: 3px 8px;
            }
        }
        
        @media (max-width: 576px) {
            .table-header {
                padding: 12px;
            }
            .table-header h2 {
                font-size: 1.1rem;
            }
            .table th, .table td {
                padding: 6px 4px;
                font-size: 0.8rem;
            }
            .search-box .row > div {
                margin-bottom: 10px;
            }
            .modal-dialog {
                margin: 10px;
            }
        }
        
        /* Custom scrollbar for table */
        .table-responsive::-webkit-scrollbar {
            height: 8px;
        }
        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }
        .table-responsive::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }
        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }
        
        /* No results message */
        .no-results {
            display: none;
        }
        
        .email-cell {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .email-btn {
            margin-top: 10px;
        }
        
        .add-request-btn {
            margin-bottom: 20px;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container-fluid py-3">
        
        <!-- Alert Messages -->
        <?php if (isset($message)): ?>
            <div class="alert alert-<?php echo $success ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                <i class="fas <?php echo $success ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-12">
                <div class="table-container">
                    <div class="table-header">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div class="mb-2 mb-md-0">
                                <h2 class="mb-1"><i class="fas fa-key me-2"></i>Password Reset Requests</h2>
                                <p class="mb-0 opacity-75">Manage all password reset requests from this dashboard</p>
                            </div>
                            <div>
                                <span class="badge bg-light text-dark fs-6">
                                    Total Requests: <?php echo $result->num_rows; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Add New Request Button -->
                    <div class="p-3 border-bottom">
                        <button class="btn btn-success add-request-btn" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="fas fa-plus me-2"></i>Add New Request
                        </button>
                    </div>

                    <!-- Search and Filter Section -->
                    <div class="search-box">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-5 col-sm-6">
                                <label for="searchInput" class="form-label fw-semibold">Search Requests</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-search text-muted"></i>
                                    </span>
                                    <input type="text" class="form-control border-start-0" id="searchInput" placeholder="Search by email...">
                                    <button class="btn btn-outline-secondary" type="button" id="clearSearch">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <label for="statusFilter" class="form-label fw-semibold">Filter by Status</label>
                                <select class="form-select" id="statusFilter">
                                    <option value="all">All Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="completed">Completed</option>
                                    <option value="expired">Expired</option>
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6">
                                <label for="sortBy" class="form-label fw-semibold">Sort By</label>
                                <select class="form-select" id="sortBy">
                                    <option value="newest">Newest First</option>
                                    <option value="oldest">Oldest First</option>
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6">
                                <button class="btn btn-primary w-100" id="resetFilters">
                                    <i class="fas fa-refresh me-1"></i> Reset
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="p-3">
                        <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                            <table class="table table-hover mb-0" id="requestTable">
                                <thead class="sticky-top" style="top: -1px;">
                                    <tr>
                                        <th>ID</th>
                                        <th>EMAIL</th>
                                        <th>REQUEST TIME</th>
                                        <th>STATUS</th>
                                        <th>ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody id="requestTableBody">
                                    <?php 
                                    if ($result->num_rows > 0) {
                                        while ($row = $result->fetch_assoc()) {
                                            // Determine status
                                            $statusValue = $row['status'] ?? 'pending';
                                            $statusClass = 'status-' . $statusValue;
                                            $statusDisplay = ucfirst($statusValue);
                                            
                                            // Get first letter for avatar
                                            $firstLetter = strtoupper(substr($row['email'], 0, 1));
                                            
                                            echo '
                                            <tr class="request-row" data-request-id="'.$row['id'].'" data-status="'.$statusValue.'" data-email="'.strtolower($row['email']).'" data-time="'.$row['time'].'">
                                                <td class="fw-bold">#'.$row['id'].'</td>
                                                <td class="email-cell">
                                                    <div class="d-flex align-items-center">
                                                        <div class="request-avatar">'.$firstLetter.'</div>
                                                        <div>
                                                            <a href="mailto:'.$row['email'].'?subject='.rawurlencode($emailSubject).'&body='.rawurlencode($emailBody).'" class="email-link fw-semibold" title="Click to send email to '.$row['email'].'">
                                                                '.$row['email'].'
                                                            </a>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>'.$row['time'].'</td>
                                                <td><span class="'.$statusClass.'">'.$statusDisplay.'</span></td>
                                                <td class="action-buttons">
                                                    <div class="d-flex flex-nowrap">
                                                        <button class="btn btn-primary btn-sm me-1" data-bs-toggle="modal" data-bs-target="#viewModal'.$row['id'].'" title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-warning btn-sm me-1" data-bs-toggle="modal" data-bs-target="#editModal'.$row['id'].'" title="Edit Request">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-success btn-sm me-1" onclick="markCompleted('.$row['id'].')" title="Mark as Completed">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button class="btn btn-danger btn-sm" onclick="confirmDelete('.$row['id'].')" title="Delete Request">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>';
                                            
                                            // View Request Modal
                                            echo '
                                            <div class="modal fade" id="viewModal'.$row['id'].'" tabindex="-1" aria-labelledby="viewModalLabel'.$row['id'].'" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="viewModalLabel'.$row['id'].'">
                                                                <i class="fas fa-key me-2"></i>Request Details
                                                            </h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row">
                                                                <div class="col-12 mb-3">
                                                                    <label class="form-label fw-semibold">Request ID</label>
                                                                    <p class="form-control bg-light">#'.$row['id'].'</p>
                                                                </div>
                                                                <div class="col-12 mb-3">
                                                                    <label class="form-label fw-semibold">Email Address</label>
                                                                    <p class="form-control bg-light">
                                                                        <a href="mailto:'.$row['email'].'?subject='.rawurlencode($emailSubject).'&body='.rawurlencode($emailBody).'" class="email-link">
                                                                            <i class="fas fa-envelope me-1"></i> '.$row['email'].'
                                                                        </a>
                                                                    </p>
                                                                </div>
                                                                <div class="col-12 mb-3">
                                                                    <label class="form-label fw-semibold">Request Time</label>
                                                                    <p class="form-control bg-light">'.$row['time'].'</p>
                                                                </div>
                                                                <div class="col-12 mb-3">
                                                                    <label class="form-label fw-semibold">Status</label>
                                                                    <p class="form-control bg-light"><span class="'.$statusClass.'">'.$statusDisplay.'</span></p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                            <a href="mailto:'.$row['email'].'?subject='.rawurlencode($emailSubject).'&body='.rawurlencode($emailBody).'" class="btn btn-primary email-btn">
                                                                <i class="fas fa-paper-plane me-1"></i> Send Email
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Edit Request Modal -->
                                            <div class="modal fade" id="editModal'.$row['id'].'" tabindex="-1" aria-labelledby="editModalLabel'.$row['id'].'" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="editModalLabel'.$row['id'].'">
                                                                <i class="fas fa-edit me-2"></i>Edit Request
                                                            </h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <form method="POST">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="id" value="'.$row['id'].'">
                                                                <div class="mb-3">
                                                                    <label for="editEmail'.$row['id'].'" class="form-label">Email Address</label>
                                                                    <input type="email" class="form-control" id="editEmail'.$row['id'].'" name="email" value="'.$row['email'].'" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label for="editStatus'.$row['id'].'" class="form-label">Status</label>
                                                                    <select class="form-select" id="editStatus'.$row['id'].'" name="status">
                                                                        <option value="pending" '.($statusValue == 'pending' ? 'selected' : '').'>Pending</option>
                                                                        <option value="completed" '.($statusValue == 'completed' ? 'selected' : '').'>Completed</option>
                                                                        <option value="expired" '.($statusValue == 'expired' ? 'selected' : '').'>Expired</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" name="update_request" class="btn btn-primary">Update Request</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>';
                                        }
                                    } else {
                                        echo '<tr><td colspan="5" class="text-center py-4">
                                                <div class="text-muted">
                                                    <i class="fas fa-key fa-3x mb-3"></i>
                                                    <h4>No Password Reset Requests</h4>
                                                    <p>There are no password reset requests in the database.</p>
                                                </div>
                                              </td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Results Count -->
                        <div class="mt-3 text-muted small" id="resultsCount">
                            Showing <?php echo $result->num_rows; ?> requests
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Request Modal -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addModalLabel">
                        <i class="fas fa-plus me-2"></i>Add New Request
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="newEmail" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="newEmail" name="email" required placeholder="Enter user email address">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_request" class="btn btn-success">Add Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Search and Filter Functionality
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const statusFilter = document.getElementById('statusFilter');
            const sortBy = document.getElementById('sortBy');
            const clearSearch = document.getElementById('clearSearch');
            const resetFilters = document.getElementById('resetFilters');
            const requestTableBody = document.getElementById('requestTableBody');
            const resultsCount = document.getElementById('resultsCount');
            const requestRows = document.querySelectorAll('.request-row');
            const totalRequests = <?php echo $result->num_rows; ?>;
            
            const originalRows = Array.from(requestRows);
            
            function filterAndSortRequests() {
                const searchTerm = searchInput.value.toLowerCase();
                const statusValue = statusFilter.value;
                const sortValue = sortBy.value;
                
                let visibleCount = 0;
                
                requestRows.forEach(row => {
                    row.style.display = '';
                });
                
                const existingNoResults = requestTableBody.querySelector('.no-results');
                if (existingNoResults) {
                    existingNoResults.remove();
                }
                
                requestRows.forEach(row => {
                    const email = row.getAttribute('data-email') || '';
                    const status = row.getAttribute('data-status') || '';
                    
                    const matchesSearch = searchTerm === '' || email.includes(searchTerm);
                    const matchesStatus = statusValue === 'all' || status === statusValue;
                    
                    if (matchesSearch && matchesStatus) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                if (sortValue !== 'newest' && visibleCount > 0) {
                    const visibleRows = Array.from(requestRows).filter(row => row.style.display !== 'none');
                    
                    visibleRows.sort((a, b) => {
                        switch(sortValue) {
                            case 'oldest':
                                const dateA = new Date(a.getAttribute('data-time'));
                                const dateB = new Date(b.getAttribute('data-time'));
                                return dateA - dateB;
                            default:
                                return 0;
                        }
                    });
                    
                    visibleRows.forEach(row => requestTableBody.appendChild(row));
                }
                
                if (visibleCount === 0) {
                    const noResultsRow = document.createElement('tr');
                    noResultsRow.className = 'no-results';
                    noResultsRow.innerHTML = `
                        <td colspan="5" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-search fa-3x mb-3"></i>
                                <h4>No Requests Found</h4>
                                <p>No password reset requests match your search criteria.</p>
                            </div>
                        </td>
                    `;
                    requestTableBody.appendChild(noResultsRow);
                }
                
                resultsCount.textContent = `Showing ${visibleCount} of ${totalRequests} requests`;
            }
            
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(filterAndSortRequests, 300);
            });
            
            statusFilter.addEventListener('change', filterAndSortRequests);
            sortBy.addEventListener('change', filterAndSortRequests);
            
            clearSearch.addEventListener('click', function() {
                searchInput.value = '';
                filterAndSortRequests();
            });
            
            resetFilters.addEventListener('click', function() {
                searchInput.value = '';
                statusFilter.value = 'all';
                sortBy.value = 'newest';
                
                requestRows.forEach(row => {
                    row.style.display = '';
                });
                
                const existingNoResults = requestTableBody.querySelector('.no-results');
                if (existingNoResults) {
                    existingNoResults.remove();
                }
                
                originalRows.forEach(row => {
                    requestTableBody.appendChild(row);
                });
                
                resultsCount.textContent = `Showing ${totalRequests} of ${totalRequests} requests`;
            });
            
            filterAndSortRequests();
        });

        // Action Functions
        function markCompleted(id) {
            if (confirm('Are you sure you want to mark this request as completed?')) {
                window.location.href = '?complete_id=' + id;
            }
        }

        function confirmDelete(id) {
            if (confirm('Are you sure you want to delete this request? This action cannot be undone.')) {
                window.location.href = '?delete_id=' + id;
            }
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>

<?php
// Close database connection
$conn->close();
?>