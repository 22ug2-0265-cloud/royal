<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $checkin   = $_POST['checkin'] ?? '';
  $checkout  = $_POST['checkout'] ?? '';
  $room_type = $_POST['room_type'] ?? '';
  $email     = $_POST['email'] ?? '';

  // Basic validation
  if (!$checkin || !$checkout || !$room_type || !$email) {
    exit('All fields are required.');
  }
  if ($checkin >= $checkout) {
    exit('Checkout date must be after check-in date.');
  }

  // Find the guest_id from email
  $guestStmt = $conn->prepare("SELECT guest_id FROM guests WHERE email = ?");
  $guestStmt->bind_param('s', $email);
  $guestStmt->execute();
  $guestStmt->bind_result($guest_id);
  $guestStmt->fetch();
  $guestStmt->close();

  if (!$guest_id) {
    exit("Email not registered. Please <a href='register.html'>register</a> first.");
  }

  // Availability: rooms of type X that DO NOT overlap any booking in [checkin, checkout)
  $sql = "
    SELECT r.room_id, r.room_type, r.price_per_night
    FROM rooms r
    WHERE r.is_active = 1
      AND r.room_type = ?
      AND r.room_id NOT IN (
        SELECT b.room_id
        FROM bookings b
        WHERE ( ? < b.checkout_date ) AND ( ? > b.checkin_date )
      )
  ";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('sss', $room_type, $checkout, $checkin);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows === 0) {
    echo "No $room_type rooms available for these dates.";
  } else {
    echo "<h3>Available $room_type rooms</h3>";
    while ($row = $result->fetch_assoc()) {
      $room_id = $row['room_id'];
      $price   = $row['price_per_night'];
      echo "<div>
              Room ID: {$room_id} | LKR {$price} per night
              <form action='book.php' method='POST' style='display:inline'>
                <input type='hidden' name='guest_id' value='{$guest_id}'>
                <input type='hidden' name='room_id' value='{$room_id}'>
                <input type='hidden' name='checkin' value='{$checkin}'>
                <input type='hidden' name='checkout' value='{$checkout}'>
                <button type='submit'>Book this room</button>
              </form>
            </div><br>";
    }
  }
  $stmt->close();
}
$conn->close();
