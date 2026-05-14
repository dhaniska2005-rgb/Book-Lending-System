<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

include 'db.php';

// Initialize message variables
$message = '';
$message_class = '';

// Check if the borrowed book ID is provided in the URL
if (isset($_GET['id'])) {
    $borrowed_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];

    // Fetch borrowed book details
    $stmt = $conn->prepare("
        SELECT bb.*, b.book_name 
        FROM borrowed_books bb
        JOIN books b ON bb.book_id = b.id
        WHERE bb.id = ? AND bb.user_id = ?
    ");
    $stmt->execute([$borrowed_id, $user_id]);
    $borrowed_book = $stmt->fetch();

    if (!$borrowed_book) {
        $message = "Invalid request or book not found!";
        $message_class = "error";
    } 
    // Check if the book is already returned
    elseif ($borrowed_book['return_date'] !== null) {
        $message = "This book has already been returned.";
        $message_class = "error";
    } else {
        // Calculate fine if overdue (₹10 per day)
        $return_date = date('Y-m-d');
        $due_date = $borrowed_book['due_date'];
        $fine_amount = 0;

        if (strtotime($return_date) > strtotime($due_date)) {
            $days_overdue = (strtotime($return_date) - strtotime($due_date)) / (60 * 60 * 24);
            $fine_amount = $days_overdue * 10; // ₹10 per day fine
        }

        // Start a transaction
        $conn->beginTransaction();

        try {
            // Update the borrowed_books table
            $stmt = $conn->prepare("
                UPDATE borrowed_books 
                SET return_date = ?, fine_amount = ? 
                WHERE id = ?
            ");
            $stmt->execute([$return_date, $fine_amount, $borrowed_id]);

            // Update the copies_available in the books table
            $stmt = $conn->prepare("
                UPDATE books 
                SET copies_available = copies_available + 1 
                WHERE id = ?
            ");
            $stmt->execute([$borrowed_book['book_id']]);

            // Commit the transaction
            $conn->commit();

            $message = "Book returned successfully!" . ($fine_amount > 0 ? " Fine: ₹$fine_amount" : "");
            $message_class = "success";
        } catch (Exception $e) {
            // Rollback the transaction on error
            $conn->rollBack();
            $message = "Failed to return book. Please try again.";
            $message_class = "error";
        }
    }
} else {
    $message = "Invalid request!";
    $message_class = "error";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Book | Book Lending System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --accent: #4895ef;
            --danger: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
            --success: #4cc9f0;
            --warning: #f8961e;
            --gray: #6c757d;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: var(--dark);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 20px 0;
            border-radius: 0 0 15px 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
        }

        .logo i {
            margin-right: 10px;
        }

        .nav-container {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        nav {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        nav a {
            padding: 12px 20px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            text-decoration: none;
            transition: all 0.3s;
            display: flex;
            align-items: center;
        }

        nav a:hover {
            background: linear-gradient(135deg, var(--secondary), var(--primary));
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        nav a i {
            margin-right: 8px;
        }

        .return-container {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            text-align: center;
            max-width: 600px;
            margin: 0 auto;
        }

        .section-title {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: var(--primary);
            position: relative;
            padding-left: 15px;
            text-align: center;
        }

        .section-title::before {
            content: '';
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            bottom: -8px;
            height: 4px;
            width: 80px;
            background: var(--primary);
            border-radius: 5px;
        }

        .message {
            padding: 15px;
            border-radius: 8px;
            margin: 20px auto;
            text-align: center;
            max-width: 80%;
        }

        .message.success {
            background-color: #e8f5e9;
            color: var(--success);
            border-left: 5px solid var(--success);
        }

        .message.error {
            background-color: #ffebee;
            color: var(--danger);
            border-left: 5px solid var(--danger);
        }

        .book-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            text-align: left;
        }

        .book-details h3 {
            color: var(--primary);
            margin-bottom: 10px;
        }

        .detail-row {
            display: flex;
            margin-bottom: 8px;
        }

        .detail-label {
            font-weight: bold;
            width: 150px;
            color: var(--gray);
        }

        .detail-value {
            flex: 1;
        }

        .action-btn {
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 16px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-top: 20px;
            border: none;
            cursor: pointer;
        }

        .return-btn {
            background: linear-gradient(135deg, var(--success), #3ab0d3);
            color: white;
        }

        .return-btn:hover {
            background: linear-gradient(135deg, #3ab0d3, var(--success));
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .logout-btn {
            background-color: var(--danger);
            color: white;
        }

        .logout-btn:hover {
            background-color: #e5177a;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .logo {
                margin-bottom: 15px;
            }

            nav {
                flex-direction: column;
            }

            nav a {
                width: 100%;
                justify-content: center;
            }

            .return-container {
                padding: 20px;
            }

            .detail-row {
                flex-direction: column;
            }

            .detail-label {
                width: 100%;
                margin-bottom: 4px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">
                <i class="fas fa-book-open"></i>
                <span>Book Lending System</span>
            </div>
            <div class="user-info">
                <a href="logout.php" class="action-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="nav-container">
            <nav>
                <a href="user_dashboard.php">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
                <a href="borrowed_books.php">
                    <i class="fas fa-hand-holding"></i>
                    My Borrowed Books
                </a>
            </nav>
        </div>

        <div class="return-container">
            <h2 class="section-title">Return Book</h2>
            
            <?php if ($message): ?>
                <div class="message <?php echo $message_class; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($borrowed_book) && $message_class !== 'error'): ?>
                <div class="book-details">
                    <h3>Book Return Details</h3>
                    <div class="detail-row">
                        <div class="detail-label">Book Title:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($borrowed_book['book_name']); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Borrowed Date:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($borrowed_book['borrowed_date']); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Due Date:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($borrowed_book['due_date']); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Return Date:</div>
                        <div class="detail-value"><?php echo date('Y-m-d'); ?></div>
                    </div>
                    <?php if ($fine_amount > 0): ?>
                        <div class="detail-row">
                            <div class="detail-label">Fine Amount:</div>
                            <div class="detail-value">₹<?php echo $fine_amount; ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>