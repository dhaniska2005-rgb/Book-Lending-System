<?php
session_start();

// Check if the user is logged in as admin
if (!isset($_SESSION['admin'])) {
    header('Location: index.php');
    exit();
}

include 'db.php';

// Fetch all borrowed books with user and book details
$stmt = $conn->prepare("
    SELECT bb.id AS borrow_id, u.id AS user_id, u.username, u.email, b.id AS book_id, b.book_name, b.author, 
           bb.borrowed_date, bb.due_date, bb.return_date, bb.fine_amount 
    FROM borrowed_books bb
    JOIN users u ON bb.user_id = u.id
    JOIN books b ON bb.book_id = b.id
    ORDER BY bb.borrowed_date DESC
");
$stmt->execute();
$borrowed_books = $stmt->fetchAll();

// Generate a unique Report ID
$report_id = "REPORT-" . uniqid();

// Check if Excel download was requested
if (isset($_GET['download']) && $_GET['download'] == 'excel') {
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="library_report_'.$report_id.'.xls"');
    
    // Start Excel content
    echo "<table border='1'>";
    echo "<tr><th colspan='11'>Library Borrowed Books Report - $report_id</th></tr>";
    echo "<tr>
            <th>Borrow ID</th>
            <th>User ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Book ID</th>
            <th>Book Name</th>
            <th>Author</th>
            <th>Borrowed Date</th>
            <th>Due Date</th>
            <th>Return Date</th>
            <th>Fine Amount</th>
          </tr>";
    
    foreach ($borrowed_books as $book) {
        echo "<tr>
                <td>".htmlspecialchars($book['borrow_id'])."</td>
                <td>".htmlspecialchars($book['user_id'])."</td>
                <td>".htmlspecialchars($book['username'])."</td>
                <td>".htmlspecialchars($book['email'])."</td>
                <td>".htmlspecialchars($book['book_id'])."</td>
                <td>".htmlspecialchars($book['book_name'])."</td>
                <td>".htmlspecialchars($book['author'])."</td>
                <td>".htmlspecialchars($book['borrowed_date'])."</td>
                <td>".htmlspecialchars($book['due_date'])."</td>
                <td>".($book['return_date'] ? htmlspecialchars($book['return_date']) : 'Not returned')."</td>
                <td>".htmlspecialchars($book['fine_amount'])."</td>
              </tr>";
    }
    
    echo "</table>";
    exit(); // Stop further script execution after sending Excel file
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Generate Report</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Additional Custom Styles for Generate Report Page */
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

        h2 {
            text-align: center;
            color: #4a5568;
            font-size: 2rem;
            margin-bottom: 20px;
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

        table {
            width: 90%;
            margin: 20px auto;
            border-collapse: collapse;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        table th,
        table td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        table th {
            background: linear-gradient(135deg, #6e45e2, #88d3ce);
            color: #fff;
            font-weight: bold;
        }

        table tr:hover {
            background-color: #f7fafc;
        }

        .report-id {
            text-align: center;
            font-size: 1.5rem;
            color: #4a5568;
            margin: 20px 0;
        }

        .message {
            text-align: center;
            color: #4a5568;
            font-size: 1.2rem;
            margin-top: 20px;
        }

        .download-btn {
            display: block;
            width: 200px;
            margin: 20px auto;
            padding: 12px;
            text-align: center;
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        .download-btn:hover {
            background: linear-gradient(135deg, #45a049, #4caf50);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <h1>Final Report</h1>
    <nav>
        <a href="admin_dashboard.php">Back to Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>

    <div class="report-id">
        Report ID: <?php echo htmlspecialchars($report_id); ?>
    </div>

    <a href="generate_report.php?download=excel" class="download-btn">Download as Excel</a>

    <h2>Borrowed Books Report</h2>
    <?php if (count($borrowed_books) > 0): ?>
        <table>
            <tr>
                <th>Borrow ID</th>
                <th>User ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Book ID</th>
                <th>Book Name</th>
                <th>Author</th>
                <th>Borrowed Date</th>
                <th>Due Date</th>
                <th>Return Date</th>
                <th>Fine Amount</th>
            </tr>
            <?php foreach ($borrowed_books as $book): ?>
            <tr>
                <td><?php echo htmlspecialchars($book['borrow_id']); ?></td>
                <td><?php echo htmlspecialchars($book['user_id']); ?></td>
                <td><?php echo htmlspecialchars($book['username']); ?></td>
                <td><?php echo htmlspecialchars($book['email']); ?></td>
                <td><?php echo htmlspecialchars($book['book_id']); ?></td>
                <td><?php echo htmlspecialchars($book['book_name']); ?></td>
                <td><?php echo htmlspecialchars($book['author']); ?></td>
                <td><?php echo htmlspecialchars($book['borrowed_date']); ?></td>
                <td><?php echo htmlspecialchars($book['due_date']); ?></td>
                <td><?php echo htmlspecialchars($book['return_date'] ?? 'Not returned'); ?></td>
                <td><?php echo htmlspecialchars($book['fine_amount']); ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p class="message">No borrowed books found.</p>
    <?php endif; ?>
</body>
</html>