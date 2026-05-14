<?php
include 'db.php';

$message = '';
$show_form = true;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $username = $_POST['username'] ?? ''; // Get username from POST data
    
    try {
        // First check what columns exist in the users table
        $columns = $conn->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
        
        // First check if email already exists
        $check_email_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email_stmt->execute([$email]);
        
        if ($check_email_stmt->rowCount() > 0) {
            $message = "<div class='message error'>This email is already registered. Please use a different email or <a href='index.php'>login</a>.</div>";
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
                    $message = "<div class='message success'>Registration successful! <a href='index.php'>Login here</a></div>";
                    $show_form = false;
                }
            }
        }
    } catch (PDOException $e) {
        $message = "<div class='message error'>Registration error: " . htmlspecialchars($e->getMessage()) . "</div>";
        $show_form = true;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Registration</title>
    <link rel="stylesheet" href="styles.css">
    <style>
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

        form {
            max-width: 400px;
            margin: 20px auto;
            padding: 25px;
            background: #ffffff;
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
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus {
            border-color: #6e45e2;
            outline: none;
            box-shadow: 0 0 8px rgba(110, 69, 226, 0.3);
        }

        button[type="submit"] {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #6e45e2, #88d3ce);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        button[type="submit"]:hover {
            background: linear-gradient(135deg, #88d3ce, #6e45e2);
            transform: translateY(-2px);
        }

        .message {
            max-width: 400px;
            margin: 20px auto;
            padding: 12px;
            text-align: center;
            border-radius: 8px;
            font-weight: bold;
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
    </style>
</head>
<body>
    <h1>Register</h1>
    <?php echo $message; ?>
    
    <?php if ($show_form): ?>
    <form method="POST">
        <label>Username:</label>
        <input type="text" name="username" required><br>
        <label>Email:</label>
        <input type="email" name="email" required><br>
        <label>Password:</label>
        <input type="password" name="password" required><br>
        <button type="submit">Register</button>
        <p style="text-align: center; margin-top: 15px;">
            Already have an account? <a href="index.php">Login here</a>
        </p>
    </form>
    <?php endif; ?>
</body>
</html>