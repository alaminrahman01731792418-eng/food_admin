<?php 
include('database_server/connection.php');
include('navbar.php');


$sql = "SELECT * FROM `useraccount`";
$result = $conn->query($sql);
?>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-table me-1"></i>
        User Account Table
    </div>
    <div class="card-body">
        <table id="datatablesSimple" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>NAME</th>
                    <th>USERNAME</th>
                    <th>EMAIL</th>
                    <th>DATE OF BIRTH</th>
                    <th>PHONE</th>
                    <th>TIME</th>
                    <th>STATUS</th>
                    <th>ACTION</th> <!-- নতুন কলাম -->
                </tr>
            </thead>
            <tbody>
                <?php 
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo '
                        <tr>
                            <td>'.$row['id'].'</td>
                            <td>'.$row['name'].'</td>
                            <td>'.$row['username'].'</td>
                            <td>'.$row['email'].'</td>
                            <td>'.$row['birthday'].'</td>
                            <td>'.$row['phone'].'</td>
                            <td>'.$row['time'].'</td>
                            <td>'.$row['stutas'].'</td>
                            <td>
                                <a href="user_oder.php?id='.$row['id'].'" class="btn btn-primary btn-sm">
                                    View Details
                                </a>
                            </td>
                        </tr>';
                    }
                } else {
                    echo '<tr><td colspan="9">No data found</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>
