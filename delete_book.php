<?php
session_start();

// Check if the user is logged in as admin
if (!isset($_SESSION['admin'])) {
    header('Location: index.php');
    exit();
}

include 'db.php';

// Check if the book ID is provided in the URL
if (isset($_GET['id'])) {
    $book_id = $_GET['id'];

    // Delete the book from the database
    $stmt = $conn->prepare("DELETE FROM books WHERE id = ?");
    if ($stmt->execute([$book_id])) {
        echo "<div class='message success'>Book deleted successfully!</div>";
    } else {
        echo "<div class='message error'>Failed to delete book.</div>";
    }
} else {
    echo "<div class='message error'>Invalid request!</div>";
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Book</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Delete Book</h1>
    <nav>
        <a href="admin_dashboard.php">Back to Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
</body>
</html>