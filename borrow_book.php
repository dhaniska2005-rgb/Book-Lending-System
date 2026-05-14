<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

include 'db.php';

// Check if the book ID is provided in the URL
if (isset($_GET['book_id'])) {
    $book_id = $_GET['book_id'];
    $user_id = $_SESSION['user_id'];

    // Fetch book details
    $stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();

    if (!$book) {
        echo "<div class='message error'>Book not found!</div>";
        exit();
    }

    // Check if the book is available
    if ($book['copies_available'] <= 0) {
        echo "<div class='message error'>No copies available for borrowing.</div>";
        exit();
    }

    // Generate unique borrow ID
    $borrow_uid = uniqid('BORROW-', true);
    $borrowed_date = date('Y-m-d');
    $due_date = date('Y-m-d', strtotime('+14 days')); // 14 days borrowing period

    // Start a transaction
    $conn->beginTransaction();

    try {
        // Insert into borrowed_books table with unique borrow ID
        $stmt = $conn->prepare("INSERT INTO borrowed_books (borrow_uid, user_id, book_id, borrowed_date, due_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$borrow_uid, $user_id, $book_id, $borrowed_date, $due_date]);

        // Update the copies_available in the books table
        $stmt = $conn->prepare("UPDATE books SET copies_available = copies_available - 1 WHERE id = ?");
        $stmt->execute([$book_id]);

        // Commit the transaction
        $conn->commit();

        echo "<div class='message success'>Book borrowed successfully!<br>Borrow ID: $borrow_uid<br>Due date: $due_date</div>";
    } catch (Exception $e) {
        // Rollback the transaction on error
        $conn->rollBack();
        echo "<div class='message error'>Failed to borrow book. Please try again.</div>";
    }
} else {
    echo "<div class='message error'>Invalid request!</div>";
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Borrow Book</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        /* Additional Custom Styles for Borrow Book Page */
        body {
            background: linear-gradient(135deg, #f0f4f8, #d9e2ec);
            color: #2d3748;
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        h1 {
            text-align: center;
            font-size: 2.5rem;
            background: linear-gradient(135deg, #6e45e2, #88d3ce);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-top: 20px;
        }

        nav {
            text-align: center;
            margin: 20px 0;
            padding: 12px;
            background: linear-gradient(135deg, #6e45e2, #88d3ce);
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        nav a {
            margin: 0 12px;
            text-decoration: none;
            color: #fff;
            font-weight: bold;
            padding: 10px 18px;
            border-radius: 8px;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        nav a:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .message {
            max-width: 600px;
            margin: 20px auto;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            font-weight: bold;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .message.success {
            background: #e6fffa;
            color: #2c7a7b;
            border: 1px solid #b2f5ea;
        }

        .message.error {
            background: #fff5f5;
            color: #c53030;
            border: 1px solid #fed7d7;
        }

        .borrow-id {
            font-family: monospace;
            font-size: 1.1rem;
            background: #f0f4f8;
            padding: 8px 12px;
            border-radius: 4px;
            display: inline-block;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <h1>Borrow Book</h1>
    <nav>
        <a href="user_dashboard.php">Back to Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
</body>
</html>