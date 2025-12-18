<!DOCTYPE html>
<html>
<head>
    <title>Registration Result</title>
    <link rel="stylesheet" href="resgistration.css">
    <style>
        .message {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
            text-align: center;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .field-error {
            color: #d9534f;
            font-size: 12px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Registration Result</h1>
        
        <?php
        // Start session
        session_start();
        
        // File to store users
        $users_file = 'users.json';
        
        // Check if form was submitted
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            
            // Get form data
            $name = trim($_POST["name"]);
            $email = trim($_POST["email"]);
            $password = $_POST["password"];
            $confirm_password = $_POST["confirm_password"];
            
            // Array to store errors
            $errors = [];
            
            // 1. Validate Name
            if (empty($name)) {
                $errors['name'] = "Name is required";
            } elseif (strlen($name) < 2) {
                $errors['name'] = "Name must be at least 2 characters";
            }
            
            // 2. Validate Email
            if (empty($email)) {
                $errors['email'] = "Email is required";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = "Please enter a valid email address";
            }
            
            // 3. Validate Password
            if (empty($password)) {
                $errors['password'] = "Password is required";
            } else {
                // Check password length
                if (strlen($password) < 8) {
                    $errors['password'] = "Password must be at least 8 characters";
                }
                
                // Check for at least one number
                if (!preg_match("/[0-9]/", $password)) {
                    $errors['password'] = "Password must contain at least one number";
                }
                
                // Check for at least one letter
                if (!preg_match("/[a-zA-Z]/", $password)) {
                    $errors['password'] = "Password must contain at least one letter";
                }
                
                // Check for at least one special character
                if (!preg_match("/[!@#$%^&*()\-_=+{};:,<.>]/", $password)) {
                    $errors['password'] = "Password must contain at least one special character (!@#$%^&*)";
                }
            }
            
            // 4. Validate Confirm Password
            if (empty($confirm_password)) {
                $errors['confirm_password'] = "Please confirm your password";
            } elseif ($password != $confirm_password) {
                $errors['confirm_password'] = "Passwords do not match";
            }
            
            // If there are errors, show them
            if (!empty($errors)) {
                echo '<div class="message error">Please fix the following errors:</div>';
                ?>
                
                <!-- Show form again with errors -->
                <form method="POST" action="registration.php">
                    
                    <div class="form-group">
                        <label>Full Name:</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
                        <?php if (isset($errors['name'])): ?>
                            <div class="field-error"><?php echo $errors['name']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address:</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                        <?php if (isset($errors['email'])): ?>
                            <div class="field-error"><?php echo $errors['email']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label>Password:</label>
                        <input type="password" name="password" required>
                        <?php if (isset($errors['password'])): ?>
                            <div class="field-error"><?php echo $errors['password']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm Password:</label>
                        <input type="password" name="confirm_password" required>
                        <?php if (isset($errors['confirm_password'])): ?>
                            <div class="field-error"><?php echo $errors['confirm_password']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="submit-btn">Try Again</button>
                    
                </form>
                
                <?php
            } else {
                // If no errors, process registration
                
                try {
                    // Read existing users from JSON file
                    if (file_exists($users_file)) {
                        $users_json = file_get_contents($users_file);
                        $users = json_decode($users_json, true);
                        
                        // If file is empty or invalid, start with empty array
                        if ($users === null) {
                            $users = [];
                        }
                    } else {
                        // If file doesn't exist, start with empty array
                        $users = [];
                        
                        // Try to create the file
                        if (!file_put_contents($users_file, json_encode([]))) {
                            throw new Exception("Cannot create users file. Please check file permissions.");
                        }
                    }
                    
                    // Check if email already exists
                    foreach ($users as $user) {
                        if ($user['email'] === $email) {
                            throw new Exception("This email is already registered.");
                        }
                    }
                    
                    // Hash the password for security
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Create user array
                    $new_user = [
                        'id' => uniqid(), // Generate unique ID
                        'name' => $name,
                        'email' => $email,
                        'password' => $hashed_password,
                        'registered_at' => date('Y-m-d H:i:s')
                    ];
                    
                    // Add new user to users array
                    $users[] = $new_user;
                    
                    // Write updated users array back to JSON file
                    $result = file_put_contents($users_file, json_encode($users, JSON_PRETTY_PRINT));
                    
                    if ($result === false) {
                        throw new Exception("Error saving user data. Please try again.");
                    }
                    
                    // Show success message
                    echo '<div class="message success">';
                    echo '<h3>Registration Successful!</h3>';
                    echo '<p>Welcome, ' . htmlspecialchars($name) . '!</p>';
                    echo '<p>Your account has been created successfully.</p>';
                    echo '</div>';
                    
                    echo '<p style="text-align: center; margin-top: 20px;">';
                    echo '<a href="registration.html" style="color: #337ab7; text-decoration: none;">';
                    echo '← Back to Registration Form';
                    echo '</a>';
                    echo '</p>';
                    
                } catch (Exception $e) {
                    // Show error message
                    echo '<div class="message error">';
                    echo '<h3>Registration Failed</h3>';
                    echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '</div>';
                    
                    echo '<p style="text-align: center; margin-top: 20px;">';
                    echo '<a href="registration.html" style="color: #337ab7; text-decoration: none;">';
                    echo '← Try Again';
                    echo '</a>';
                    echo '</p>';
                }
            }
            
        } else {
            // If someone tries to access this page directly without submitting form
            echo '<div class="message error">';
            echo '<p>No form data submitted. Please use the registration form.</p>';
            echo '</div>';
            
            echo '<p style="text-align: center; margin-top: 20px;">';
            echo '<a href="registration.html" style="color: #337ab7; text-decoration: none;">';
            echo '← Go to Registration Form';
            echo '</a>';
            echo '</p>';
        }
        ?>
        
    </div>
</body>
</html>