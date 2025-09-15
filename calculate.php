<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $room_type = $_POST['room_type'] ?? '';
  $nights    = intval($_POST['nights'] ?? 0);

  if (!$room_type || $nights < 1) {
    exit('Provide room type and nights >= 1.');
  }

  $stmt = $conn->prepare("SELECT price_per_night FROM rooms WHERE room_type = ? AND is_active = 1 LIMIT 1");
  $stmt->bind_param('s', $room_type);
  $stmt->execute();
  $stmt->bind_result($price);
  $stmt->fetch();
  $stmt->close();

  if (!$price) {
    exit('Room type not found.');
  }

  $total = $price * $nights;
  echo "Estimated cost for {$nights} night(s) in a {$room_type} room: LKR {$total}";
}
$conn->close();
