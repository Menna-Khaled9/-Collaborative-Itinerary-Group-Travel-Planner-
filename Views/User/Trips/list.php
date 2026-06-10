
<?php
require_once '../../../Controllers/DBController.php';

$db = new DBController();
$conn = $db->openConnection();

$result = $conn->query("SELECT * FROM trip ORDER BY trip_id DESC");
?>
<!DOCTYPE html>
<html>
<head>
<title>Trips</title>

<style>
body{
    font-family:Arial;
    background:#eef2f7;
    padding:30px;
}

.container{
    max-width:1000px;
    margin:auto;
}

/* Header */
.header{
    display:flex;
    align-items:center;
    gap:15px;
    margin-bottom:20px;
}

.header h2{
    margin:0;
    color:#2563eb;
}

.home-btn{
    position:fixed;      /* stays at the top-right */
    top:20px;
    right:20px;

    display:inline-flex;
    align-items:center;
    gap:8px;

    padding:12px 20px;
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
    color:white;
    text-decoration:none;
    border-radius:12px;
    font-size:15px;
    font-weight:600;

    box-shadow:0 4px 12px rgba(37,99,235,.25);
    transition:all .3s ease;
    z-index:1000;
}

.home-btn:hover{
    background:linear-gradient(135deg,#1d4ed8,#1e40af);
    transform:translateY(-2px);
    box-shadow:0 8px 20px rgba(37,99,235,.35);
}

/* Table */
table{
    width:100%;
    background:white;
    border-collapse:collapse;
    border-radius:10px;
    overflow:hidden;
}

th{
    background:#2563eb;
    color:white;
    padding:12px;
}

td{
    padding:12px;
    border-bottom:1px solid #ddd;
}

/* Action Buttons */
.action-btn{
    padding:6px 10px;
    border-radius:6px;
    text-decoration:none;
    color:white;
}

.edit{
    background:#f59e0b;
}

.delete{
    background:#ef4444;
}

/* Success Messages */
.success{
    background:#dcfce7;
    padding:10px;
    margin-bottom:10px;
    border-radius:8px;
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <a href="/travel_planner/Views/User/homepage.php" class="home-btn">
            ← Return to Homepage
        </a>

        <h2>Your Trips</h2>
    </div>

    <?php if(isset($_GET['success'])) { ?>
        <div class="success">Trip created successfully.</div>
    <?php } ?>

    <?php if(isset($_GET['deleted'])) { ?>
        <div class="success">Trip deleted successfully.</div>
    <?php } ?>

    <?php if(isset($_GET['updated'])) { ?>
        <div class="success">Trip updated successfully.</div>
    <?php } ?>

    <table>

        <tr>
            <th>Name</th>
            <th>Description</th>
            <th>Status</th>
            <th>Budget</th>
            <th>Start Date</th>
            <th>End Date</th>
            <th>Actions</th>
        </tr>

        <?php while($row = $result->fetch_assoc()) { ?>

        <tr>

            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['description']) ?></td>
            <td><?= htmlspecialchars($row['status']) ?></td>
            <td><?= htmlspecialchars($row['budget']) ?></td>
            <td><?= htmlspecialchars($row['start_date']) ?></td>
            <td><?= htmlspecialchars($row['end_date']) ?></td>

            <td>
                <a class="action-btn edit"
                   href="edit.php?id=<?= $row['trip_id'] ?>">
                    Edit
                </a>

                <a class="action-btn delete"
                   href="../../../Controllers/TripController.php?action=delete&id=<?= $row['trip_id'] ?>"
                   onclick="return confirm('Delete this trip?')">
                    Delete
                </a>
            </td>

        </tr>

        <?php } ?>

    </table>

</div>

</body>
</html>
```
