<?php

require_once __DIR__ . '/DBController.php';
require_once __DIR__ . '/../Models/Activity.php';

session_start();

$db = new DBController();
$conn = $db->openConnection();

/* =========================
   UNAUTHORIZED PAGE
========================= */
function unauthorizedPage(){
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Unauthorized Access</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:'Inter',sans-serif;
    background:linear-gradient(135deg,#eef2ff,#dbeafe);
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    padding:20px;
}

.card{
    width:100%;
    max-width:520px;
    background:white;
    border-radius:28px;
    padding:45px 35px;
    text-align:center;
    box-shadow:0 15px 40px rgba(0,0,0,.08);
    border:1px solid #dbeafe;
}

.icon{
    width:95px;
    height:95px;
    margin:0 auto 24px;
    border-radius:50%;
    background:#fee2e2;
    display:flex;
    justify-content:center;
    align-items:center;
    font-size:44px;
}

h1{
    font-size:34px;
    color:#0f172a;
    margin-bottom:14px;
}

p{
    color:#64748b;
    line-height:1.8;
    font-size:16px;
    margin-bottom:30px;
}

.actions{
    display:flex;
    justify-content:center;
    gap:14px;
    flex-wrap:wrap;
}

.btn{
    text-decoration:none;
    padding:14px 22px;
    border-radius:14px;
    font-weight:600;
    transition:.25s;
}

.primary{
    background:#2563eb;
    color:white;
}

.primary:hover{
    background:#1d4ed8;
    transform:translateY(-2px);
}

.secondary{
    background:#f8fafc;
    color:#0f172a;
    border:1px solid #cbd5e1;
}

.secondary:hover{
    background:#e2e8f0;
    transform:translateY(-2px);
}
</style>
</head>

<body>

<div class="card">

    <div class="icon">🚫</div>

    <h1>Unauthorized Action</h1>

    <p>
        Only the trip leader can approve or reject activities.
        You do not have permission to perform this action.
    </p>

    <div class="actions">

        <a href="../Views/User/ViewTrips.php" class="btn primary">
            Back to Upcoming Trips
        </a>

        <a href="javascript:history.back()" class="btn secondary">
            Go Back
        </a>

    </div>

</div>

</body>
</html>
<?php
exit();
}


/* =========================
   HELPERS
========================= */

function notify($conn, $user_id, $message){
    $stmt = $conn->prepare("
        INSERT INTO notification (user_id, message)
        VALUES (?, ?)
    ");
    $stmt->bind_param("is", $user_id, $message);
    $stmt->execute();
}

function getTripLeader($conn, $activity_id){
    $stmt = $conn->prepare("
        SELECT t.leader_id
        FROM activity a
        JOIN itinerary i ON a.itinerary_id = i.itinerary_id
        JOIN trip t ON i.trip_id = t.trip_id
        WHERE a.activity_id = ?
    ");
    $stmt->bind_param("i", $activity_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res['leader_id'] ?? null;
}

/* ================= CREATE ================= */
if(isset($_POST['create'])){

    $activity = new Activity($conn);

    $activity->user_id = $_SESSION['user']['id'];
    $activity->itinerary_id = (int)$_POST['itinerary_id'];
    $activity->description = $_POST['description'];
    $activity->cost = $_POST['cost'];
    $activity->start_date = $_POST['start_date'];

    $activity->create();

    // notify leader
    $stmt = $conn->prepare("
        SELECT t.leader_id
        FROM itinerary i
        JOIN trip t ON i.trip_id = t.trip_id
        WHERE i.itinerary_id = ?
    ");
    $stmt->bind_param("i", $activity->itinerary_id);
    $stmt->execute();
    $leader = $stmt->get_result()->fetch_assoc()['leader_id'];

    notify($conn, $leader, "New activity proposed");

    header("Location: ../Views/User/activityManagement.php?itinerary_id=".$activity->itinerary_id);
    exit;
}

/* ================= APPROVE ================= */
if(isset($_GET['approve'])){

    $activity_id = (int)$_GET['approve'];
    $user_id = $_SESSION['user']['id'];

    $leader_id = getTripLeader($conn, $activity_id);

    if($leader_id != $user_id){
        unauthorizedPage();
    }

    // get owner
    $stmt = $conn->prepare("SELECT user_id FROM activity WHERE activity_id=?");
    $stmt->bind_param("i", $activity_id);
    $stmt->execute();
    $owner = $stmt->get_result()->fetch_assoc()['user_id'];

    $activity = new Activity($conn);
    $activity->activity_id = $activity_id;
    $activity->approve();

    notify($conn, $owner, "Your activity was approved ✅");

    header("Location: ../Views/User/activityManagement.php?itinerary_id=".$_GET['itinerary_id']);
    exit;
}

/* ================= REJECT ================= */
if(isset($_GET['reject'])){

    $activity_id = (int)$_GET['reject'];
    $user_id = $_SESSION['user']['id'];

    $leader_id = getTripLeader($conn, $activity_id);

    if($leader_id != $user_id){
        unauthorizedPage();
    }

    // get owner
    $stmt = $conn->prepare("SELECT user_id FROM activity WHERE activity_id=?");
    $stmt->bind_param("i", $activity_id);
    $stmt->execute();
    $owner = $stmt->get_result()->fetch_assoc()['user_id'];

    $activity = new Activity($conn);
    $activity->activity_id = $activity_id;
    $activity->reject();

    notify($conn, $owner, "Your activity was rejected ❌");

    header("Location: ../Views/User/activityManagement.php?itinerary_id=".$_GET['itinerary_id']);
    exit;
}

/* ================= GOING ================= */
if(isset($_GET['going'])){

    $activity_id = (int)$_GET['going'];

    $stmt = $conn->prepare("
        UPDATE activity
        SET rsvp_status='going'
        WHERE activity_id=?
    ");
    $stmt->bind_param("i", $activity_id);
    $stmt->execute();

    header("Location: ../Views/User/activityManagement.php?itinerary_id=".$_GET['itinerary_id']);
    exit;
}

/* ================= NOT GOING ================= */
if(isset($_GET['notgoing'])){

    $activity_id = (int)$_GET['notgoing'];

    $stmt = $conn->prepare("
        UPDATE activity
        SET rsvp_status='not_going'
        WHERE activity_id=?
    ");
    $stmt->bind_param("i", $activity_id);
    $stmt->execute();

    header("Location: ../Views/User/activityManagement.php?itinerary_id=".$_GET['itinerary_id']);
    exit;
}