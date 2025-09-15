<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $booking_id  = intval($_POST['booking_id'] ?? 0);
  $amount      = floatval($_POST['amount'] ?? 0);
  $cardnumber  = preg_replace('/\D/', '', $_POST['cardnumber'] ?? '');

  if (!$booking_id || $amount <= 0 || !$cardnumber) {
    exit('Invalid payment details.');
  }

  // Verify booking exists and amount matches
  $chk = $conn->prepare("SELECT total_cost FROM bookings WHERE booking_id = ?");
  $chk->bind_param('i', $booking_id);
  $chk->execute();
  $res = $chk->get_result()->fetch_assoc();
  $chk->close();

  if (!$res) {
    exit('Booking not found.');
  }
  if (abs($res['total_cost'] - $amount) > 0.01) {
    exit('Amount does not match booking total.');
  }

  // Simulate success; store only last 4 digits
  $last4 = substr($cardnumber, -4);

  $ins = $conn->prepare("INSERT INTO payments (booking_id, amount, card_last4) VALUES (?, ?, ?)");
  $ins->bind_param('ids', $booking_id, $amount, $last4);

  if ($ins->execute()) {
    echo "Payment successful. Card **** **** **** {$last4}.<br>";
    echo "<a href='search.html'>Make another booking</a>";
  } else {
    echo "Payment error: " . $conn->error;
  }
  $ins->close();
}
$conn->close();
