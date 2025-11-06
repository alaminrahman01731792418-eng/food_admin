<?php 
include('database_server/connection.php');

// URL থেকে user id নেওয়া
$user_id = $_GET['id'] ?? '';

if(empty($user_id)){
    die("<div class='alert alert-danger text-center mt-4'>❌ Invalid User ID</div>");
}

// payment টেবিল থেকে ডেটা আনা
$sql = "SELECT * FROM `payment` WHERE `userid` = '$user_id'";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- ✅ Mobile responsive -->
<title>User Order Details</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    body {
        background-color: #f8f9fa;
    }
    .card {
        border-radius: 10px;
    }
    table {
        font-size: 14px; /* ছোট স্ক্রিনে সুন্দর দেখাবে */
    }
    @media (max-width: 768px) {
        table thead {
            display: none; /* মোবাইলে table header hide */
        }
        table, table tbody, table tr, table td {
            display: block;
            width: 100%;
        }
        table tr {
            margin-bottom: 15px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 4px rgba(0,0,0,0.1);
            padding: 10px;
        }
        table td {
            text-align: right;
            padding-left: 50%;
            position: relative;
        }
        table td::before {
            content: attr(data-label);
            position: absolute;
            left: 10px;
            width: 45%;
            padding-left: 10px;
            font-weight: bold;
            text-align: left;
            color: #0d6efd;
        }
    }
</style>
</head>
<body>

<div class="container mt-4 mb-5">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white text-center">
            <h5 class="mb-0">User Payment Details (User ID: <?php echo htmlspecialchars($user_id); ?>)</h5>
        </div>
        <div class="card-body">

            <?php 
            if ($result->num_rows > 0) {
                echo '<div class="table-responsive">'; // ✅ Bootstrap responsive wrapper
                echo '<table class="table table-bordered table-striped text-center align-middle">';
                echo '<thead class="table-dark">
                        <tr>
                            <th>Payment ID</th>
                            <th>Name</th>
                            <th>Item Count</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                      </thead>';
                echo '<tbody>';
                while ($row = $result->fetch_assoc()) {
                    echo '
                    <tr>
                        <td data-label="Payment ID">'.$row['id'].'</td>
                        <td data-label="Name">'.$row['customerName'].'</td>
                        <td data-label="Item Count">'.$row['paymentAmount'].'</td>
                        <td data-label="Location">'.$row['location'].'</td>
                        <td data-label="Status">'.$row['orderStatus'].'</td>
                        <td data-label="Date">'.$row['dateItem'].'</td>
                    </tr>';
                }
                echo '</tbody></table>';
                echo '</div>'; // end table-responsive
            } else {
                echo '<div class="alert alert-warning text-center">⚠️ No payment records found for this user.</div>';
            }
            ?>

            <div class="text-center mt-3">
                <a href="index.php" class="btn btn-secondary">⬅ Back to User List</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
