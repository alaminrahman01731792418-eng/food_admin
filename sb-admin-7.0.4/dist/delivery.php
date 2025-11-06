<?php 
include('database_server/connection.php');
include('servic/navbar.php');

// Database operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $id = $_POST['id'] ?? 0;
        
        if ($action == 'update') {
            // Update payment
            $customerName = $conn->real_escape_string($_POST['customerName']);
            $itemName = $conn->real_escape_string($_POST['itemName']);
            $itemCount = intval($_POST['itemCount']);
            $paymentAmount = floatval($_POST['paymentAmount']);
            $location = $conn->real_escape_string($_POST['location']);
            $orderStatus = $conn->real_escape_string($_POST['orderStatus']);
            $userid = $conn->real_escape_string($_POST['userid']);
            
            $sql = "UPDATE payment SET 
                    customerName = '$customerName',
                    itemName = '$itemName', 
                    itemCount = $itemCount,
                    paymentAmount = $paymentAmount,
                    location = '$location',
                    orderStatus = '$orderStatus',
                    userid = '$userid'
                    WHERE id = $id";
            
            if ($conn->query($sql) === TRUE) {
                $message = "Payment updated successfully!";
                $success = true;
            } else {
                $message = "Error updating payment: " . $conn->error;
                $success = false;
            }
            
        } elseif ($action == 'delete') {
            // Delete payment
            $sql = "DELETE FROM payment WHERE id = $id";
            
            if ($conn->query($sql) === TRUE) {
                $message = "Payment deleted successfully!";
                $success = true;
            } else {
                $message = "Error deleting payment: " . $conn->error;
                $success = false;
            }
        } elseif ($action == 'add') {
            // Add new payment
            $customerName = $conn->real_escape_string($_POST['customerName']);
            $itemName = $conn->real_escape_string($_POST['itemName']);
            $itemCount = intval($_POST['itemCount']);
            $paymentAmount = floatval($_POST['paymentAmount']);
            $location = $conn->real_escape_string($_POST['location']);
            $orderStatus = $conn->real_escape_string($_POST['orderStatus']);
            $userid = $conn->real_escape_string($_POST['userid']);
            
            $sql = "INSERT INTO payment (customerName, itemName, itemCount, paymentAmount, location, orderStatus, userid, dateItem) 
                    VALUES ('$customerName', '$itemName', $itemCount, $paymentAmount, '$location', '$orderStatus', '$userid', NOW())";
            
            if ($conn->query($sql) === TRUE) {
                $message = "Payment added successfully!";
                $success = true;
            } else {
                $message = "Error adding payment: " . $conn->error;
                $success = false;
            }
        }
        
        // Redirect to show message
        header("Location: ".$_SERVER['PHP_SELF']."?message=".urlencode($message)."&success=".($success ? 'true' : 'false'));
        exit();
    }
}

// Fetch all payments
$sql = "SELECT * FROM `payment` ORDER BY dateItem DESC";
$result = $conn->query($sql);
$totalPayments = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management</title>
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
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
        }
        .status-processing {
            background-color: #cce7ff;
            color: #004085;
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
        .payment-avatar {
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
        .amount-badge {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 0.85em;
        }
        .btn-add-new {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
            font-weight: 600;
        }
        .btn-add-new:hover {
            background: linear-gradient(135deg, #218838 0%, #1e9e8a 100%);
            color: white;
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
            .payment-avatar {
                width: 30px;
                height: 30px;
                font-size: 0.8em;
            }
            .action-buttons .btn {
                padding: 4px 6px;
                font-size: 0.7em;
            }
            .status-pending, .status-completed, .status-cancelled, .status-processing {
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
                                <h2 class="mb-1"><i class="fas fa-credit-card me-2"></i>Payment Management</h2>
                                <p class="mb-0 opacity-75">Manage all payment records from this dashboard</p>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="badge bg-light text-dark fs-6 me-3">
                                    Total Payments: <?php echo $totalPayments; ?>
                                </span>
                                <button class="btn btn-add-new" data-bs-toggle="modal" data-bs-target="#addModal">
                                    <i class="fas fa-plus me-1"></i> Add New Payment
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filter Section -->
                    <div class="search-box">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4 col-sm-6">
                                <label for="searchInput" class="form-label fw-semibold">Search Payments</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-search text-muted"></i>
                                    </span>
                                    <input type="text" class="form-control border-start-0" id="searchInput" placeholder="Search by customer name, item name, location...">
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
                                    <option value="processing">Processing</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <label for="sortBy" class="form-label fw-semibold">Sort By</label>
                                <select class="form-select" id="sortBy">
                                    <option value="newest">Newest First</option>
                                    <option value="oldest">Oldest First</option>
                                    <option value="amount-high">Amount (High to Low)</option>
                                    <option value="amount-low">Amount (Low to High)</option>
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
                            <table class="table table-hover mb-0" id="paymentTable">
                                <thead class="sticky-top" style="top: -1px;">
                                    <tr>
                                        <th>ID</th>
                                        <th>CUSTOMER</th>
                                        <th>ITEM INFO</th>
                                        <th>AMOUNT</th>
                                        <th>LOCATION</th>
                                        <th>ORDER DATE</th>
                                        <th>STATUS</th>
                                        <th>USER ID</th>
                                        <th>ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody id="paymentTableBody">
                                    <?php 
                                    if ($result->num_rows > 0) {
                                        while ($row = $result->fetch_assoc()) {
                                            // Status styling with proper display text
                                            $statusValue = strtolower($row['orderStatus']);
                                            $statusDisplay = '';
                                            $statusClass = '';
                                            
                                            if ($statusValue == 'completed') {
                                                $statusClass = 'status-completed';
                                                $statusDisplay = 'Completed';
                                            } elseif ($statusValue == 'pending') {
                                                $statusClass = 'status-pending';
                                                $statusDisplay = 'Pending';
                                            } elseif ($statusValue == 'processing') {
                                                $statusClass = 'status-processing';
                                                $statusDisplay = 'Processing';
                                            } else {
                                                $statusClass = 'status-cancelled';
                                                $statusDisplay = ucfirst($statusValue);
                                            }
                                            
                                            // Get first letter for avatar
                                            $firstLetter = strtoupper(substr($row['customerName'], 0, 1));
                                            
                                            // Format date
                                            $orderDate = date('M j, Y g:i A', strtotime($row['dateItem']));
                                            
                                            echo '
                                            <tr class="payment-row" data-payment-id="'.$row['id'].'" data-status="'.$statusValue.'" data-customer="'.strtolower($row['customerName']).'" data-item="'.strtolower($row['itemName']).'" data-location="'.strtolower($row['location']).'" data-amount="'.$row['paymentAmount'].'" data-date="'.$row['dateItem'].'">
                                                <td class="fw-bold">#'.$row['id'].'</td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="payment-avatar">'.$firstLetter.'</div>
                                                        <div>
                                                            <div class="fw-semibold">'.$row['customerName'].'</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold">'.$row['itemName'].'</div>
                                                    <small class="text-muted">Qty: '.$row['itemCount'].'</small>
                                                </td>
                                                <td><span class="amount-badge">$'.$row['paymentAmount'].'</span></td>
                                                <td>'.$row['location'].'</td>
                                                <td>'.$orderDate.'</td>
                                                <td><span class="'.$statusClass.'">'.$statusDisplay.'</span></td>
                                                <td>'.$row['userid'].'</td>
                                                <td class="action-buttons">
                                                    <div class="d-flex flex-nowrap">
                                                        <button class="btn btn-primary btn-sm me-1 view-payment" data-id="'.$row['id'].'" title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-warning btn-sm me-1 edit-payment" data-id="'.$row['id'].'" title="Edit Payment">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-danger btn-sm delete-payment" data-id="'.$row['id'].'" data-customer="'.$row['customerName'].'" data-amount="'.$row['paymentAmount'].'" title="Delete Payment">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>';
                                        }
                                    } else {
                                        echo '<tr><td colspan="9" class="text-center py-4">
                                                <div class="text-muted">
                                                    <i class="fas fa-credit-card fa-3x mb-3"></i>
                                                    <h4>No Payments Found</h4>
                                                    <p>There are no payment records in the database.</p>
                                                </div>
                                              </td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Results Count -->
                        <div class="mt-3 text-muted small" id="resultsCount">
                            Showing <?php echo $totalPayments; ?> payments
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Payment Modal -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addModalLabel">
                            <i class="fas fa-plus-circle me-2"></i>Add New Payment
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="addCustomerName" class="form-label">Customer Name *</label>
                                <input type="text" class="form-control" id="addCustomerName" name="customerName" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="addItemName" class="form-label">Item Name *</label>
                                <input type="text" class="form-control" id="addItemName" name="itemName" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="addItemCount" class="form-label">Item Quantity *</label>
                                <input type="number" class="form-control" id="addItemCount" name="itemCount" required min="1" value="1">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="addPaymentAmount" class="form-label">Payment Amount ($) *</label>
                                <input type="number" step="0.01" class="form-control" id="addPaymentAmount" name="paymentAmount" required min="0">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="addLocation" class="form-label">Location *</label>
                                <input type="text" class="form-control" id="addLocation" name="location" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="addOrderStatus" class="form-label">Order Status</label>
                                <select class="form-select" id="addOrderStatus" name="orderStatus">
                                    <option value="pending">Pending</option>
                                    <option value="processing">Processing</option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label for="addUserid" class="form-label">User ID</label>
                                <input type="text" class="form-control" id="addUserid" name="userid">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Payment Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalLabel">
                        <i class="fas fa-receipt me-2"></i>Payment Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="viewModalBody">
                    <!-- Content will be loaded via JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Payment Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">
                            <i class="fas fa-edit me-2"></i>Edit Payment
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="editModalBody">
                        <!-- Content will be loaded via JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger" id="deleteModalLabel">
                            <i class="fas fa-exclamation-triangle me-2"></i>Confirm Delete
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="deleteModalBody">
                        <!-- Content will be loaded via JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const statusFilter = document.getElementById('statusFilter');
            const sortBy = document.getElementById('sortBy');
            const clearSearch = document.getElementById('clearSearch');
            const resetFilters = document.getElementById('resetFilters');
            const paymentTableBody = document.getElementById('paymentTableBody');
            const resultsCount = document.getElementById('resultsCount');
            const paymentRows = document.querySelectorAll('.payment-row');
            const totalPayments = <?php echo $totalPayments; ?>;
            
            // Store original rows for reset functionality
            const originalRows = Array.from(paymentRows);
            
            // View Payment
            document.querySelectorAll('.view-payment').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    fetchPaymentDetails(id, 'view');
                });
            });
            
            // Edit Payment
            document.querySelectorAll('.edit-payment').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    fetchPaymentDetails(id, 'edit');
                });
            });
            
            // Delete Payment
            document.querySelectorAll('.delete-payment').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const customer = this.getAttribute('data-customer');
                    const amount = this.getAttribute('data-amount');
                    
                    document.getElementById('deleteModalBody').innerHTML = `
                        <div class="text-center mb-4">
                            <i class="fas fa-trash-alt fa-3x text-danger mb-3"></i>
                            <h5>Are you sure you want to delete this payment?</h5>
                            <p class="text-muted">Payment ID: <strong>#${id}</strong></p>
                            <p class="text-muted">Customer: <strong>${customer}</strong></p>
                            <p class="text-muted">Amount: <strong>$${amount}</strong></p>
                            <p class="text-danger"><small>This action cannot be undone.</small></p>
                        </div>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="${id}">
                    `;
                    
                    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
                    deleteModal.show();
                });
            });
            
            function fetchPaymentDetails(id, type) {
                fetch('get_payment_details.php?id=' + id)
                    .then(response => response.json())
                    .then(data => {
                        if (type === 'view') {
                            showViewModal(data);
                        } else if (type === 'edit') {
                            showEditModal(data);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error loading payment details');
                    });
            }
            
            function showViewModal(data) {
                const statusClass = getStatusClass(data.orderStatus);
                const statusDisplay = getStatusDisplay(data.orderStatus);
                const orderDate = new Date(data.dateItem).toLocaleString('en-US', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                    hour: 'numeric',
                    minute: 'numeric',
                    hour12: true
                });
                
                document.getElementById('viewModalBody').innerHTML = `
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Payment ID</label>
                            <p class="form-control bg-light">#${data.id}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Customer Name</label>
                            <p class="form-control bg-light">${data.customerName}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Item Name</label>
                            <p class="form-control bg-light">${data.itemName}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Item Quantity</label>
                            <p class="form-control bg-light">${data.itemCount}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Payment Amount</label>
                            <p class="form-control bg-light fw-bold text-success">$${data.paymentAmount}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Location</label>
                            <p class="form-control bg-light">${data.location}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Order Date</label>
                            <p class="form-control bg-light">${orderDate}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Order Status</label>
                            <p class="form-control bg-light"><span class="${statusClass}">${statusDisplay}</span></p>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label fw-semibold">User ID</label>
                            <p class="form-control bg-light">${data.userid}</p>
                        </div>
                    </div>
                `;
                
                const viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
                viewModal.show();
            }
            
            function showEditModal(data) {
                document.getElementById('editModalBody').innerHTML = `
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="${data.id}">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Customer Name *</label>
                            <input type="text" class="form-control" name="customerName" value="${data.customerName}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Item Name *</label>
                            <input type="text" class="form-control" name="itemName" value="${data.itemName}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Item Quantity *</label>
                            <input type="number" class="form-control" name="itemCount" value="${data.itemCount}" required min="1">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Amount ($) *</label>
                            <input type="number" step="0.01" class="form-control" name="paymentAmount" value="${data.paymentAmount}" required min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Location *</label>
                            <input type="text" class="form-control" name="location" value="${data.location}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Order Status</label>
                            <select class="form-select" name="orderStatus">
                                <option value="pending" ${data.orderStatus === 'pending' ? 'selected' : ''}>Pending</option>
                                <option value="processing" ${data.orderStatus === 'processing' ? 'selected' : ''}>Processing</option>
                                <option value="completed" ${data.orderStatus === 'completed' ? 'selected' : ''}>Completed</option>
                                <option value="cancelled" ${data.orderStatus === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">User ID</label>
                            <input type="text" class="form-control" name="userid" value="${data.userid}">
                        </div>
                    </div>
                `;
                
                const editModal = new bootstrap.Modal(document.getElementById('editModal'));
                editModal.show();
            }
            
            function getStatusClass(status) {
                status = status.toLowerCase();
                if (status === 'completed') return 'status-completed';
                if (status === 'pending') return 'status-pending';
                if (status === 'processing') return 'status-processing';
                return 'status-cancelled';
            }
            
            function getStatusDisplay(status) {
                status = status.toLowerCase();
                if (status === 'completed') return 'Completed';
                if (status === 'pending') return 'Pending';
                if (status === 'processing') return 'Processing';
                return 'Cancelled';
            }
            
            function filterAndSortPayments() {
                const searchTerm = searchInput.value.toLowerCase();
                const statusValue = statusFilter.value;
                const sortValue = sortBy.value;
                
                let visibleCount = 0;
                
                paymentRows.forEach(row => {
                    row.style.display = '';
                });
                
                const existingNoResults = paymentTableBody.querySelector('.no-results');
                if (existingNoResults) {
                    existingNoResults.remove();
                }
                
                paymentRows.forEach(row => {
                    const customer = row.getAttribute('data-customer') || '';
                    const item = row.getAttribute('data-item') || '';
                    const location = row.getAttribute('data-location') || '';
                    const status = row.getAttribute('data-status') || '';
                    
                    const matchesSearch = searchTerm === '' || 
                                        customer.includes(searchTerm) || 
                                        item.includes(searchTerm) || 
                                        location.includes(searchTerm);
                    
                    const matchesStatus = statusValue === 'all' || status === statusValue;
                    
                    if (matchesSearch && matchesStatus) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                if (sortValue !== 'newest' && visibleCount > 0) {
                    const visibleRows = Array.from(paymentRows).filter(row => row.style.display !== 'none');
                    
                    visibleRows.sort((a, b) => {
                        switch(sortValue) {
                            case 'oldest':
                                const dateA = new Date(a.getAttribute('data-date'));
                                const dateB = new Date(b.getAttribute('data-date'));
                                return dateA - dateB;
                            case 'amount-high':
                                return parseFloat(b.getAttribute('data-amount')) - parseFloat(a.getAttribute('data-amount'));
                            case 'amount-low':
                                return parseFloat(a.getAttribute('data-amount')) - parseFloat(b.getAttribute('data-amount'));
                            default:
                                return 0;
                        }
                    });
                    
                    visibleRows.forEach(row => paymentTableBody.appendChild(row));
                }
                
                if (visibleCount === 0) {
                    const noResultsRow = document.createElement('tr');
                    noResultsRow.className = 'no-results';
                    noResultsRow.innerHTML = `
                        <td colspan="9" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-search fa-3x mb-3"></i>
                                <h4>No Payments Found</h4>
                                <p>No payments match your search criteria.</p>
                            </div>
                        </td>
                    `;
                    paymentTableBody.appendChild(noResultsRow);
                }
                
                resultsCount.textContent = `Showing ${visibleCount} of ${totalPayments} payments`;
            }
            
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(filterAndSortPayments, 300);
            });
            
            statusFilter.addEventListener('change', filterAndSortPayments);
            sortBy.addEventListener('change', filterAndSortPayments);
            
            clearSearch.addEventListener('click', function() {
                searchInput.value = '';
                filterAndSortPayments();
            });
            
            resetFilters.addEventListener('click', function() {
                searchInput.value = '';
                statusFilter.value = 'all';
                sortBy.value = 'newest';
                
                paymentRows.forEach(row => {
                    row.style.display = '';
                });
                
                const existingNoResults = paymentTableBody.querySelector('.no-results');
                if (existingNoResults) {
                    existingNoResults.remove();
                }
                
                originalRows.forEach(row => {
                    paymentTableBody.appendChild(row);
                });
                
                resultsCount.textContent = `Showing ${totalPayments} of ${totalPayments} payments`;
            });
            
            filterAndSortPayments();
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