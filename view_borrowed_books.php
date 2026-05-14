<?php
session_start();

// Check if the user is logged in as admin
if (!isset($_SESSION['admin'])) {
    header('Location: index.php');
    exit();
}

include 'db.php';

// Display message if set in session
$message = '';
if (isset($_SESSION['message'])) {
    $message = "<div class='message success'>" . $_SESSION['message'] . "</div>";
    unset($_SESSION['message']); // Clear the message after displaying
}

// Display error if set
$error = '';
if (isset($_SESSION['error'])) {
    $error = "<div class='message error'>" . $_SESSION['error'] . "</div>";
    unset($_SESSION['error']);
}

try {
    // Verify if all required tables exist
    $tables = ['borrowed_books', 'users', 'books'];
    foreach ($tables as $table) {
        $table_check = $conn->query("SHOW TABLES LIKE '$table'");
        if ($table_check->rowCount() == 0) {
            throw new Exception("The '$table' table doesn't exist in the database.");
        }
    }

    // Get the actual column names from the users table
    $columns = $conn->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    
    // Determine which identifier column to use (username, email, or name)
    $user_identifier = 'u.id'; // Default to ID
    if (in_array('username', $columns)) {
        $user_identifier = 'u.username';
    } elseif (in_array('email', $columns)) {
        $user_identifier = 'u.email';
    } elseif (in_array('name', $columns)) {
        $user_identifier = 'u.name';
    }

    // Fetch all borrowed books with user and book details
    $stmt = $conn->prepare("
        SELECT bb.borrow_uid, u.id AS user_id, $user_identifier AS user_identifier, 
               b.book_name, bb.borrowed_date, bb.due_date, 
               bb.return_date, bb.fine_amount 
        FROM borrowed_books bb
        JOIN users u ON bb.user_id = u.id
        JOIN books b ON bb.book_id = b.id
        ORDER BY bb.borrowed_date DESC
    ");
    $stmt->execute();
    $borrowed_books = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "<div class='message error'>Database error: " . $e->getMessage() . "</div>";
} catch (Exception $e) {
    $error = "<div class='message error'>" . $e->getMessage() . "</div>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowed Books | Admin Panel</title>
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

        .books-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .section-title {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: var(--primary);
            position: relative;
            padding-left: 15px;
        }

        .section-title::before {
            content: '';
            position: absolute;
            left: 0;
            top: 5px;
            height: 70%;
            width: 5px;
            background: var(--primary);
            border-radius: 5px;
        }

        .books-table {
            width: 100%;
            border-collapse: collapse;
        }

        .books-table th {
            background-color: var(--primary);
            color: white;
            padding: 15px;
            text-align: left;
        }

        .books-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        .books-table tr:last-child td {
            border-bottom: none;
        }

        .books-table tr:hover {
            background-color: #f8f9fa;
        }

        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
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

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .status-overdue {
            background-color: #ffebee;
            color: var(--danger);
        }

        .status-returned {
            background-color: #e8f5e9;
            color: var(--success);
        }

        .status-active {
            background-color: #e3f2fd;
            color: var(--accent);
        }

        .borrow-id {
            font-family: monospace;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .action-btn {
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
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

            .books-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">
                <i class="fas fa-book-open"></i>
                <span>Library Admin Panel</span>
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
        <?php echo $message; ?>
        <?php echo $error; ?>

        <div class="nav-container">
            <nav>
                <a href="admin_dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="admin_manage_users.php">
                    <i class="fas fa-users"></i>
                    Manage Users
                </a>
                <a href="generate_report.php">
                    <i class="fas fa-file-alt"></i>
                    Generate Report
                </a>
            </nav>
        </div>

        <div class="books-container">
            <h2 class="section-title">Borrowing Records</h2>
            
            <?php if (isset($borrowed_books) && count($borrowed_books) > 0): ?>
                <table class="books-table">
                    <thead>
                        <tr>
                            <th>Borrow ID</th>
                            <th>User ID</th>
                            <th>User</th>
                            <th>Book</th>
                            <th>Borrowed Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Fine</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($borrowed_books as $book): 
                            $current_date = new DateTime();
                            $due_date = new DateTime($book['due_date']);
                            $status_class = '';
                            $status_text = '';
                            
                            if ($book['return_date']) {
                                $status_class = 'status-returned';
                                $status_text = 'Returned';
                            } elseif ($current_date > $due_date) {
                                $status_class = 'status-overdue';
                                $status_text = 'Overdue';
                            } else {
                                $status_class = 'status-active';
                                $status_text = 'Active';
                            }
                        ?>
                        <tr>
                            <td><span class="borrow-id"><?php echo htmlspecialchars($book['borrow_uid']); ?></span></td>
                            <td><?php echo htmlspecialchars($book['user_id']); ?></td>
                            <td><?php echo htmlspecialchars($book['user_identifier']); ?></td>
                            <td><?php echo htmlspecialchars($book['book_name']); ?></td>
                            <td><?php echo htmlspecialchars($book['borrowed_date']); ?></td>
                            <td><?php echo htmlspecialchars($book['due_date']); ?></td>
                            <td>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                            </td>
                            <td>$<?php echo number_format($book['fine_amount'] ?? 0.00, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="message">
                    <i class="fas fa-book-open"></i>
                    <p>No books have been borrowed yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>