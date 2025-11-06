<?php 
include('database_server/connection.php');
include('servic/navbar.php');

$sql = "SELECT * FROM `useraccount`";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Account Management</title>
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
        .status-active {
            background-color: #d4edda;
            color: #155724;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
        }
        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
        }
        .status-deactive {
            background-color: #fff3cd;
            color: #856404;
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
        .user-avatar {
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
            .user-avatar {
                width: 30px;
                height: 30px;
                font-size: 0.8em;
            }
            .action-buttons .btn {
                padding: 4px 6px;
                font-size: 0.7em;
            }
            .status-active, .status-inactive, .status-deactive {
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
    </style>
</head>
<body class="bg-light">
    <div class="container-fluid py-3">
        <div class="row">
            <div class="col-12">
                <div class="table-container">
                    <div class="table-header">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div class="mb-2 mb-md-0">
                                <h2 class="mb-1"><i class="fas fa-users me-2"></i>User Accounts</h2>
                                <p class="mb-0 opacity-75">Manage all user accounts from this dashboard</p>
                            </div>
                            <div>
                                <span class="badge bg-light text-dark fs-6">
                                    Total Users: <?php echo $result->num_rows; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filter Section -->
                    <div class="search-box">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4 col-sm-6">
                                <label for="searchInput" class="form-label fw-semibold">Search Users</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-search text-muted"></i>
                                    </span>
                                    <input type="text" class="form-control border-start-0" id="searchInput" placeholder="Search by name, username, email...">
                                    <button class="btn btn-outline-secondary" type="button" id="clearSearch">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <label for="statusFilter" class="form-label fw-semibold">Filter by Status</label>
                                <select class="form-select" id="statusFilter">
                                    <option value="all">All Status</option>
                                    <option value="active">Active</option>
                                    <option value="deactive">Deactive</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <label for="sortBy" class="form-label fw-semibold">Sort By</label>
                                <select class="form-select" id="sortBy">
                                    <option value="newest">Newest First</option>
                                    <option value="oldest">Oldest First</option>
                                    <option value="name">Name A-Z</option>
                                    <option value="name-desc">Name Z-A</option>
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
                            <table class="table table-hover mb-0" id="userTable">
                                <thead class="sticky-top" style="top: -1px;">
                                    <tr>
                                        <th>ID</th>
                                        <th>USER INFO</th>
                                        <th>USERNAME</th>
                                        <th>EMAIL</th>
                                        <th>DATE OF BIRTH</th>
                                        <th>PHONE</th>
                                        <th>REGISTERED</th>
                                        <th>STATUS</th>
                                        <th>ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody id="userTableBody">
                                    <?php 
                                    if ($result->num_rows > 0) {
                                        while ($row = $result->fetch_assoc()) {
                                            // Status styling with proper display text
                                            $statusValue = strtolower($row['stutas']);
                                            $statusDisplay = '';
                                            $statusClass = '';
                                            
                                            if ($statusValue == 'active') {
                                                $statusClass = 'status-active';
                                                $statusDisplay = 'Active';
                                            } elseif ($statusValue == 'deactive' || $statusValue == 'inactive') {
                                                $statusClass = 'status-deactive';
                                                $statusDisplay = 'Deactive';
                                            } else {
                                                $statusClass = 'status-inactive';
                                                $statusDisplay = ucfirst($statusValue);
                                            }
                                            
                                            // Get first letter for avatar
                                            $firstLetter = strtoupper(substr($row['name'], 0, 1));
                                            
                                            echo '
                                            <tr class="user-row" data-user-id="'.$row['id'].'" data-status="'.$statusValue.'" data-name="'.strtolower($row['name']).'" data-username="'.strtolower($row['username']).'" data-email="'.strtolower($row['email']).'" data-registered="'.$row['time'].'">
                                                <td class="fw-bold">#'.$row['id'].'</td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="user-avatar">'.$firstLetter.'</div>
                                                        <div>
                                                            <div class="fw-semibold">'.$row['name'].'</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>@'.$row['username'].'</td>
                                                <td>'.$row['email'].'</td>
                                                <td>'.$row['birthday'].'</td>
                                                <td>'.$row['phone'].'</td>
                                                <td>'.$row['time'].'</td>
                                                <td><span class="'.$statusClass.'">'.$statusDisplay.'</span></td>
                                                <td class="action-buttons">
                                                    <div class="d-flex flex-nowrap">
                                                        <button class="btn btn-primary btn-sm me-1" data-bs-toggle="modal" data-bs-target="#viewModal'.$row['id'].'" title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-warning btn-sm me-1" data-bs-toggle="modal" data-bs-target="#editModal'.$row['id'].'" title="Edit User">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal'.$row['id'].'" title="Delete User">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>';
                                            
                                            // Modals remain the same as before
                                            echo '
                                            <!-- View User Modal -->
                                            <div class="modal fade" id="viewModal'.$row['id'].'" tabindex="-1" aria-labelledby="viewModalLabel'.$row['id'].'" aria-hidden="true">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="viewModalLabel'.$row['id'].'">
                                                                <i class="fas fa-user me-2"></i>User Details
                                                            </h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row">
                                                                <div class="col-md-6 mb-3">
                                                                    <label class="form-label fw-semibold">Full Name</label>
                                                                    <p class="form-control bg-light">'.$row['name'].'</p>
                                                                </div>
                                                                <div class="col-md-6 mb-3">
                                                                    <label class="form-label fw-semibold">Username</label>
                                                                    <p class="form-control bg-light">@'.$row['username'].'</p>
                                                                </div>
                                                                <div class="col-md-6 mb-3">
                                                                    <label class="form-label fw-semibold">Email Address</label>
                                                                    <p class="form-control bg-light">'.$row['email'].'</p>
                                                                </div>
                                                                <div class="col-md-6 mb-3">
                                                                    <label class="form-label fw-semibold">Phone Number</label>
                                                                    <p class="form-control bg-light">'.$row['phone'].'</p>
                                                                </div>
                                                                <div class="col-md-6 mb-3">
                                                                    <label class="form-label fw-semibold">Date of Birth</label>
                                                                    <p class="form-control bg-light">'.$row['birthday'].'</p>
                                                                </div>
                                                                <div class="col-md-6 mb-3">
                                                                    <label class="form-label fw-semibold">Registration Date</label>
                                                                    <p class="form-control bg-light">'.$row['time'].'</p>
                                                                </div>
                                                                <div class="col-md-6 mb-3">
                                                                    <label class="form-label fw-semibold">Account Status</label>
                                                                    <p class="form-control bg-light"><span class="'.$statusClass.'">'.$statusDisplay.'</span></p>
                                                                </div>
                                                                <div class="col-md-6 mb-3">
                                                                    <label class="form-label fw-semibold">User ID</label>
                                                                    <p class="form-control bg-light">#'.$row['id'].'</p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Edit User Modal -->
                                            <div class="modal fade" id="editModal'.$row['id'].'" tabindex="-1" aria-labelledby="editModalLabel'.$row['id'].'" aria-hidden="true">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="editModalLabel'.$row['id'].'">
                                                                <i class="fas fa-edit me-2"></i>Edit User: '.$row['name'].'
                                                            </h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <form action="update_user.php" method="POST">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="id" value="'.$row['id'].'">
                                                                <div class="row">
                                                                    <div class="col-md-6 mb-3">
                                                                        <label for="editName'.$row['id'].'" class="form-label">Full Name</label>
                                                                        <input type="text" class="form-control" id="editName'.$row['id'].'" name="name" value="'.$row['name'].'" required>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <label for="editUsername'.$row['id'].'" class="form-label">Username</label>
                                                                        <input type="text" class="form-control" id="editUsername'.$row['id'].'" name="username" value="'.$row['username'].'" required>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <label for="editEmail'.$row['id'].'" class="form-label">Email Address</label>
                                                                        <input type="email" class="form-control" id="editEmail'.$row['id'].'" name="email" value="'.$row['email'].'" required>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <label for="editPhone'.$row['id'].'" class="form-label">Phone Number</label>
                                                                        <input type="text" class="form-control" id="editPhone'.$row['id'].'" name="phone" value="'.$row['phone'].'">
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <label for="editBirthday'.$row['id'].'" class="form-label">Date of Birth</label>
                                                                        <input type="date" class="form-control" id="editBirthday'.$row['id'].'" name="birthday" value="'.$row['birthday'].'">
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <label for="editStatus'.$row['id'].'" class="form-label">Account Status</label>
                                                                        <select class="form-select" id="editStatus'.$row['id'].'" name="status">
                                                                            <option value="active" '.($statusValue == 'active' ? 'selected' : '').'>Active</option>
                                                                            <option value="deactive" '.($statusValue == 'deactive' || $statusValue == 'inactive' ? 'selected' : '').'>Deactive</option>
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" class="btn btn-primary">Update User</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Delete Confirmation Modal -->
                                            <div class="modal fade" id="deleteModal'.$row['id'].'" tabindex="-1" aria-labelledby="deleteModalLabel'.$row['id'].'" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title text-danger" id="deleteModalLabel'.$row['id'].'">
                                                                <i class="fas fa-exclamation-triangle me-2"></i>Confirm Delete
                                                            </h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="text-center mb-4">
                                                                <i class="fas fa-trash-alt fa-3x text-danger mb-3"></i>
                                                                <h5>Are you sure you want to delete this user?</h5>
                                                                <p class="text-muted">User: <strong>'.$row['name'].'</strong> (@'.$row['username'].')</p>
                                                                <p class="text-danger"><small>This action cannot be undone.</small></p>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <a href="delete_user.php?id='.$row['id'].'" class="btn btn-danger">Delete User</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>';
                                        }
                                    } else {
                                        echo '<tr><td colspan="9" class="text-center py-4">
                                                <div class="text-muted">
                                                    <i class="fas fa-users fa-3x mb-3"></i>
                                                    <h4>No Users Found</h4>
                                                    <p>There are no user accounts in the database.</p>
                                                </div>
                                              </td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Results Count -->
                        <div class="mt-3 text-muted small" id="resultsCount">
                            Showing <?php echo $result->num_rows; ?> users
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Search and Filter JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const statusFilter = document.getElementById('statusFilter');
            const sortBy = document.getElementById('sortBy');
            const clearSearch = document.getElementById('clearSearch');
            const resetFilters = document.getElementById('resetFilters');
            const userTable = document.getElementById('userTable');
            const userTableBody = document.getElementById('userTableBody');
            const resultsCount = document.getElementById('resultsCount');
            const userRows = document.querySelectorAll('.user-row');
            const totalUsers = <?php echo $result->num_rows; ?>;
            
            // Store original rows for reset functionality
            const originalRows = Array.from(userRows);
            
            function filterAndSortUsers() {
                const searchTerm = searchInput.value.toLowerCase();
                const statusValue = statusFilter.value;
                const sortValue = sortBy.value;
                
                let visibleCount = 0;
                
                // First, show all rows and remove any existing no-results message
                userRows.forEach(row => {
                    row.style.display = '';
                });
                
                // Remove any existing no-results row
                const existingNoResults = userTableBody.querySelector('.no-results');
                if (existingNoResults) {
                    existingNoResults.remove();
                }
                
                // Filter rows
                userRows.forEach(row => {
                    const name = row.getAttribute('data-name') || '';
                    const username = row.getAttribute('data-username') || '';
                    const email = row.getAttribute('data-email') || '';
                    const status = row.getAttribute('data-status') || '';
                    
                    const matchesSearch = searchTerm === '' || 
                                        name.includes(searchTerm) || 
                                        username.includes(searchTerm) || 
                                        email.includes(searchTerm);
                    
                    const matchesStatus = statusValue === 'all' || status === statusValue;
                    
                    if (matchesSearch && matchesStatus) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                // Sort rows if needed
                if (sortValue !== 'newest' && visibleCount > 0) {
                    const visibleRows = Array.from(userRows).filter(row => row.style.display !== 'none');
                    
                    visibleRows.sort((a, b) => {
                        switch(sortValue) {
                            case 'oldest':
                                const dateA = new Date(a.getAttribute('data-registered'));
                                const dateB = new Date(b.getAttribute('data-registered'));
                                return dateA - dateB;
                            case 'name':
                                return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name'));
                            case 'name-desc':
                                return b.getAttribute('data-name').localeCompare(a.getAttribute('data-name'));
                            default:
                                return 0;
                        }
                    });
                    
                    // Reorder rows in DOM
                    visibleRows.forEach(row => userTableBody.appendChild(row));
                }
                
                // Show no results message if needed
                if (visibleCount === 0) {
                    const noResultsRow = document.createElement('tr');
                    noResultsRow.className = 'no-results';
                    noResultsRow.innerHTML = `
                        <td colspan="9" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-search fa-3x mb-3"></i>
                                <h4>No Users Found</h4>
                                <p>No users match your search criteria.</p>
                            </div>
                        </td>
                    `;
                    userTableBody.appendChild(noResultsRow);
                }
                
                // Update results count
                resultsCount.textContent = `Showing ${visibleCount} of ${totalUsers} users`;
            }
            
            // Event listeners with debouncing for search
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(filterAndSortUsers, 300);
            });
            
            statusFilter.addEventListener('change', filterAndSortUsers);
            sortBy.addEventListener('change', filterAndSortUsers);
            
            clearSearch.addEventListener('click', function() {
                searchInput.value = '';
                filterAndSortUsers();
            });
            
            resetFilters.addEventListener('click', function() {
                searchInput.value = '';
                statusFilter.value = 'all';
                sortBy.value = 'newest';
                
                // Reset all rows to visible
                userRows.forEach(row => {
                    row.style.display = '';
                });
                
                // Remove no-results message if exists
                const existingNoResults = userTableBody.querySelector('.no-results');
                if (existingNoResults) {
                    existingNoResults.remove();
                }
                
                // Reset to original order
                originalRows.forEach(row => {
                    userTableBody.appendChild(row);
                });
                
                // Update results count
                resultsCount.textContent = `Showing ${totalUsers} of ${totalUsers} users`;
            });
            
            // Initialize
            filterAndSortUsers();
        });
    </script>
    
    <!-- Success/Error Alert Messages -->
    <?php
    if(isset($_GET['message'])) {
        $message = $_GET['message'];
        $alertType = isset($_GET['success']) && $_GET['success'] == 'true' ? 'alert-success' : 'alert-danger';
        echo '
        <div class="position-fixed top-0 end-0 p-3" style="z-index: 11">
            <div class="alert '.$alertType.' alert-dismissible fade show" role="alert">
                <i class="fas '.($alertType == 'alert-success' ? 'fa-check-circle' : 'fa-exclamation-circle').' me-2"></i>
                '.$message.'
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>';
    }
    ?>
</body>
</html>