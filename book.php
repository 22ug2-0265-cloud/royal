<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $guest_id = intval($_POST['guest_id'] ?? 0);
  $room_id  = intval($_POST['room_id'] ?? 0);
  $checkin  = $_POST['checkin'] ?? '';
  $checkout = $_POST['checkout'] ?? '';

  if (!$guest_id || !$room_id || !$checkin || !$checkout) {
    exit('Missing booking information.');
  }

  // Re-check availability (server-side safety)
  $sql = "SELECT COUNT(*) AS overlaps
          FROM bookings
          WHERE room_id = ?
            AND (? < checkout_date) AND (? > checkin_date)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('iss', $room_id, $checkout, $checkin);
  $stmt->execute();
  $res = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if ($res['overlaps'] > 0) {
    exit('Sorry, room was just booked by someone else. Go back and search again.');
  }

  // Get price
  $priceStmt = $conn->prepare("SELECT price_per_night FROM rooms WHERE room_id = ?");
  $priceStmt->bind_param('i', $room_id);
  $priceStmt->execute();
  $priceStmt->bind_result($price);
  $priceStmt->fetch();
  $priceStmt->close();

  // Nights = DATEDIFF(checkout, checkin)
  $nights = (new DateTime($checkout))->diff(new DateTime($checkin))->days;
  $total  = $price * $nights;

  // Create booking
  $ins = $conn->prepare("INSERT INTO bookings (guest_id, room_id, checkin_date, checkout_date, total_cost)
                         VALUES (?, ?, ?, ?, ?)");
  $ins->bind_param('iSSSd', $guest_id, $room_id, $checkin, $checkout, $total); // iSSSd: i, string caps fine in PHP 8
  // Some PHP versions require 'isssd' (all lowercase except i & d). Use this safer one:
  $ins->bind_param('iissd', $guest_id, $room_id, $checkin, $checkout, $total);

  if ($ins->execute()) {
    $booking_id = $ins->insert_id;
    echo "Booking created. Total cost: LKR {$total}.<br>";
    echo "<a href='payment.html?booking_id={$booking_id}&amount={$total}'>Proceed to Payment</a>";
  } else {
    echo "Error creating booking: " . $conn->error;
  }
  $ins->close();
}
$conn->close();
