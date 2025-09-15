<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $fullname = trim($_POST['fullname'] ?? '');
  $email    = trim($_POST['email'] ?? '');
  $phone    = trim($_POST['phone'] ?? '');
  $password = $_POST['password'] ?? '';

  if ($fullname && $email && $phone && $password) {
    $hash = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $conn->prepare("INSERT INTO guests (fullname, email, phone, password_hash) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('ssss', $fullname, $email, $phone, $hash);

    if ($stmt->execute()) {
      echo "Registration successful. <a href='search.html'>Search rooms</a>";
    } else {
      if ($conn->errno == 1062) {
        echo "Email already registered.";
      } else {
        echo "Error: " . $conn->error;
      }
    }
    $stmt->close();
  } else {
    echo "All fields are required.";
  }
}
$conn->close();
