<?php
// Enable exception mode for mysqli
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


$host = "localhost";  
$user = "root";       
$pass = "";           
$dbname = "tradesense"; 

try {
    // Create connection with exception mode
    $conn = new mysqli($host, $user, $pass, $dbname);
    $conn->set_charset("utf8mb4"); 

    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password']; 
    $role_id = 2; // Default role for users

    // Check if email or username already exists
    $checkQuery = "SELECT * FROM Users WHERE Username=? OR Email=?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("ss", $username, $email);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows > 0) {
        echo "Username or Email already exists!";
    } else {
        // Insert new user
        $insertQuery = "INSERT INTO Users (Username, Email, Password, RoleID) VALUES (?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param("sssi", $username, $email, $password, $role_id);

        // Try executing and catch trigger errors
        try {
            $insertStmt->execute();
            echo "Registration successful!";
        } catch (mysqli_sql_exception $e) {
            echo "Registration failed: " . htmlspecialchars($e->getMessage());
        }

        $insertStmt->close();
    }

    $checkStmt->close();
    $conn->close();

} catch (mysqli_sql_exception $e) {
    // Catch connection or prep errors
    die("Database error: " . htmlspecialchars($e->getMessage()));
}
?>
