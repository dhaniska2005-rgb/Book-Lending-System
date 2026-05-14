<?php
session_start();

// Check if the user is logged in as admin
if (!isset($_SESSION['admin'])) {
    header('Location: index.php');
    exit();
}

include 'db.php';

$message = '';
$show_form = true;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $username = $_POST['username'] ?? '';
    
    try {
        // First check what columns exist in the users table
        $columns = $conn->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
        
        // Check if email already exists
        $check_email_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email_stmt->execute([$email]);
        
        if ($check_email_stmt->rowCount() > 0) {
            $message = "<div class='message error'>This email is already registered. Please use a different email.</div>";
            $show_form = true;
        } else {
            // Only check username uniqueness if the column exists
            $username_exists = false;
            if (in_array('username', $columns)) {
                $check_username_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
                $check_username_stmt->execute([$username]);
                $username_exists = $check_username_stmt->rowCount() > 0;
            }
            
            if ($username_exists) {
                $message = "<div class='message error'>This username is already taken. Please choose a different one.</div>";
                $show_form = true;
            } else {
                // Prepare the appropriate INSERT statement
                if (in_array('username', $columns)) {
                    $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                    $result = $stmt->execute([$username, $email, $password]);
                } elseif (in_array('name', $columns)) {
                    $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                    $result = $stmt->execute([$username, $email, $password]);
                } else {
                    $stmt = $conn->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
                    $result = $stmt->execute([$email, $password]);
                }
                
                if ($result) {
                    $message = "<div class='message success'>User added successfully!</div>";
                    $show_form = false;
                } else {
                    $message = "<div class='message error'>Error adding user. Please try again.</div>";
                    $show_form = true;
                }
            }
        }
    } catch (PDOException $e) {
        $message = "<div class='message error'>Database error: " . $e->getMessage() . "</div>";
        $show_form = true;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add User - Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Additional Custom Styles for Add User Page */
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

        form {
            width: 50%;
            margin: 20px auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #4a5568;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus {
            border-color: #6e45e2;
            outline: none;
        }

        button {
            display: block;
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #6e45e2, #88d3ce);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        button:hover {
            background: linear-gradient(135deg, #88d3ce, #6e45e2);
            transform: translateY(-2px);
        }

        .message {
            text-align: center;
            padding: 15px;
            margin: 20px auto;
            width: 50%;
            border-radius: 8px;
            font-weight: bold;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <h1>Add New User</h1>
    <nav>
        <a href="admin_manage_users.php">Back to User Management</a>
        <a href="admin_dashboard.php">Admin Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>

    <?php echo $message; ?>

    <?php if ($show_form): ?>
    <form method="POST">
        <label>Username:</label>
        <input type="text" name="username" required><br>

        <label>Email:</label>
        <input type="email" name="email" required><br>

        <label>Password:</label>
        <input type="password" name="password" required><br>

        <button type="submit">Add User</button>
    </form>
    <?php else: ?>
    <div style="text-align: center; margin-top: 20px;">
        <a href="add_user.php" class="button">Add Another User</a>
    </div>
    <?php endif; ?>
</body>
</html>