# TradeSense - Stock Management System

A comprehensive database-driven stock management system designed to facilitate real-time portfolio tracking, transaction management, and market analysis for investors and financial institutions.

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Technical Architecture](#technical-architecture)
- [Database Schema](#database-schema)
- [Installation](#installation)
- [Usage](#usage)
- [API Documentation](#api-documentation)
- [Database Operations](#database-operations)
- [Security](#security)
- [Contributing](#contributing)

## Overview

TradeSense is a robust stock management system built to handle the complexities of modern stock trading. The system provides a scalable backend infrastructure that manages user portfolios, executes trades, validates transactions, and maintains comprehensive historical records. Designed with data integrity and performance as core principles, TradeSense leverages MySQL's advanced features including stored procedures, triggers, and views to automate critical financial operations.

### Problem Statement

In the fast-paced domain of stock trading, investors require a reliable, secure, and efficient system to manage their transactions, portfolios, and market data. Traditional solutions often lack the integration between transaction management and portfolio tracking, leading to data inconsistencies and delayed updates. TradeSense addresses these challenges by providing:

- Real-time portfolio valuation and tracking
- Automated trade validation and execution
- Comprehensive transaction history
- Role-based access control
- Data integrity through database constraints and triggers

## Features

### User Management
- Secure user registration with unique username and email validation
- Password encryption and validation (requires numeric and special characters)
- Role-based access control (Admin, Trader roles)
- Email format validation through database triggers

### Stock Information Management
- Comprehensive stock catalog with company details
- Sector-based stock categorization (Technology, Finance, Healthcare, etc.)
- Support for multiple stock symbols and real-time data integration

### Portfolio Tracking
- Real-time portfolio holdings with quantity and purchase price tracking
- Automatic calculation of total investment per stock
- Prevention of duplicate stock entries per user
- Automatic portfolio updates on transaction completion

### Transaction Processing
- Support for BUY and SELL transaction types
- Transaction fee calculation and tracking
- Transaction status monitoring (Pending, Completed, Failed)
- Comprehensive transaction history with timestamps
- Automated portfolio updates through database triggers

### Trade Validation
- Pre-transaction validation to prevent selling more shares than owned
- Automatic quantity verification against current holdings
- Transaction rollback on validation failures
- Post-transaction portfolio cleanup (removes zero-quantity holdings)

## Technical Architecture

### Tech Stack

#### Backend
- **Database**: MySQL 8.0
- **Server-Side Language**: PHP 7.4+
- **Database Extension**: MySQLi / PDO

#### Frontend
- **Markup**: HTML5
- **Styling**: CSS3
- **Client-Side Scripting**: JavaScript (vanilla)

#### Database Features
- **Stored Procedures**: Automated buy/sell operations
- **Triggers**: Input validation, transaction validation, portfolio updates
- **Views**: Simplified portfolio querying
- **Constraints**: Foreign keys, unique constraints, check constraints

### System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                     Client Layer                             │
│                  (HTML/CSS/JavaScript)                       │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       │ HTTP Requests
                       ▼
┌─────────────────────────────────────────────────────────────┐
│                 Application Layer                            │
│                   (PHP Backend)                              │
│  - User Authentication                                       │
│  - Transaction Management                                    │
│  - Portfolio Queries                                         │
│  - Session Management                                        │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       │ SQL Queries/Procedures
                       ▼
┌─────────────────────────────────────────────────────────────┐
│                   Database Layer                             │
│                    (MySQL 8.0)                               │
│  ┌─────────────┐  ┌──────────────┐  ┌──────────────┐       │
│  │   Tables    │  │   Triggers   │  │  Procedures  │       │
│  │  - Users    │  │  - Validate  │  │  - BuyStock  │       │
│  │  - Stocks   │  │  - Before    │  │  - SellStock │       │
│  │  - Portfolio│  │    Sell      │  └──────────────┘       │
│  │  - Trans.   │  │  - After     │                          │
│  └─────────────┘  │    Sell      │                          │
│                   └──────────────┘                          │
└─────────────────────────────────────────────────────────────┘
```

## Database Schema

### Entity-Relationship Model

The system implements a normalized database design following third normal form (3NF) principles. The schema consists of seven primary tables with well-defined relationships:

#### Core Tables

**UserRoles**
```sql
UserRoles(RoleID, RoleName)
```
Defines available user roles for access control.

**Users**
```sql
Users(UserID, UserName, Password, Email, RoleID, CreatedAt)
```
Stores user credentials and profile information. References UserRoles for role-based access.

**StockSectors**
```sql
StockSectors(SectorID, SectorName)
```
Categorizes stocks by industry sector.

**Stocks**
```sql
Stocks(StockSymbol, CompanyName, SectorID)
```
Contains stock information with sector classification.

**Portfolio**
```sql
Portfolio(PortfolioID, UserID, StockSymbol, Quantity, PurchasePrice)
```
Tracks user holdings with unique constraint on (UserID, StockSymbol).

**TransactionTypes**
```sql
TransactionTypes(TransactionTypeID, TypeName)
```
Defines transaction types (BUY, SELL).

**Transactions**
```sql
Transactions(TransactionID, UserID, StockSymbol, Quantity, 
             TransactionTypeID, TransactionPrice, TransactionFee, 
             Status, Date)
```
Records all trading activities with complete audit trail.

### Relationships

- Users **HasRole** UserRoles (Many-to-One)
- Users **Owns** Portfolio (One-to-Many)
- Users **Performs** Transactions (One-to-Many)
- Portfolio **Contains** Transactions (One-to-Many)
- Stocks **BelongsTo** StockSectors (Many-to-One)
- Transactions **Involves** Stocks (Many-to-One)
- Transactions **HasType** TransactionTypes (Many-to-One)

### Key Constraints

1. **Referential Integrity**
   - Cascading deletes for user-owned data (Portfolio, Transactions)
   - Restrict deletes for reference tables (UserRoles, TransactionTypes)
   - Set NULL for optional references (Stock sectors)

2. **Data Validation**
   - Unique constraints on usernames and emails
   - Check constraints for non-negative quantities and prices
   - Enum constraints for transaction status and types

3. **Business Rules**
   - Unique (UserID, StockSymbol) in Portfolio prevents duplicate holdings
   - Quantity must be greater than 0 for transactions
   - Quantity must be non-negative in Portfolio

## Installation

### Prerequisites

- PHP 7.4 or higher
- MySQL Server 8.0 or higher
- Apache/Nginx web server (XAMPP, WAMP, or LAMP stack recommended)
- Web browser (Chrome, Firefox, Safari, or Edge)

### Step 1: Clone the Repository

```bash
git clone https://github.com/Devansh2809/TradeSense.git
cd TradeSense
```

### Step 2: Set Up Web Server

If you don't have a web server installed:

**Option 1: XAMPP (Recommended for beginners)**
1. Download and install [XAMPP](https://www.apachefriends.org/)
2. Start Apache and MySQL services from XAMPP Control Panel

**Option 2: WAMP (Windows)**
1. Download and install [WAMP](https://www.wampserver.com/)
2. Start all services

**Option 3: MAMP (macOS)**
1. Download and install [MAMP](https://www.mamp.info/)
2. Start servers

**Option 4: Manual Setup**
- Install Apache/Nginx separately
- Install PHP and configure with your web server
- Install MySQL separately

### Step 3: Move Project to Web Root

Copy the TradeSense folder to your web server's document root:
- XAMPP: `C:\xampp\htdocs\TradeSense` (Windows) or `/opt/lampp/htdocs/TradeSense` (Linux)
- WAMP: `C:\wamp64\www\TradeSense`
- MAMP: `/Applications/MAMP/htdocs/TradeSense`

### Step 4: Database Setup

1. Start your MySQL server

2. Create the database:
```bash
mysql -u root -p
```

```sql
CREATE DATABASE tradesense;
USE tradesense;
```

3. Execute the DDL commands to create tables:

```sql
-- Create reference tables first
CREATE TABLE UserRoles (
    RoleID INT PRIMARY KEY AUTO_INCREMENT,
    RoleName VARCHAR(20) UNIQUE NOT NULL
);

CREATE TABLE StockSectors (
    SectorID INT PRIMARY KEY AUTO_INCREMENT,
    SectorName VARCHAR(50) UNIQUE NOT NULL
);

CREATE TABLE TransactionTypes (
    TransactionTypeID INT PRIMARY KEY AUTO_INCREMENT,
    TypeName ENUM('BUY', 'SELL') UNIQUE NOT NULL
);

-- Create main tables
CREATE TABLE Users (
    UserID INT PRIMARY KEY AUTO_INCREMENT,
    Username VARCHAR(50) UNIQUE NOT NULL,
    Password VARCHAR(255) NOT NULL,
    Email VARCHAR(100) UNIQUE NOT NULL,
    RoleID INT NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (RoleID) REFERENCES UserRoles(RoleID) ON DELETE RESTRICT
);

CREATE TABLE Stocks (
    StockSymbol VARCHAR(10) PRIMARY KEY,
    CompanyName VARCHAR(100) NOT NULL,
    SectorID INT,
    FOREIGN KEY (SectorID) REFERENCES StockSectors(SectorID) ON DELETE SET NULL
);

CREATE TABLE Portfolio (
    PortfolioID INT PRIMARY KEY AUTO_INCREMENT,
    UserID INT,
    StockSymbol VARCHAR(10),
    Quantity INT NOT NULL CHECK (Quantity >= 0),
    PurchasePrice DECIMAL(10,2) NOT NULL CHECK (PurchasePrice >= 0),
    FOREIGN KEY (UserID) REFERENCES Users(UserID) ON DELETE CASCADE,
    FOREIGN KEY (StockSymbol) REFERENCES Stocks(StockSymbol) ON DELETE CASCADE,
    UNIQUE (UserID, StockSymbol)
);

CREATE TABLE Transactions (
    TransactionID INT PRIMARY KEY AUTO_INCREMENT,
    UserID INT,
    StockSymbol VARCHAR(10),
    Quantity INT NOT NULL CHECK (Quantity > 0),
    TransactionTypeID INT NOT NULL,
    TransactionPrice DECIMAL(10,2) NOT NULL CHECK (TransactionPrice >= 0),
    TransactionFee DECIMAL(10,2) DEFAULT 0,
    Status ENUM('Pending', 'Completed', 'Failed') DEFAULT 'Completed',
    Date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (UserID) REFERENCES Users(UserID) ON DELETE CASCADE,
    FOREIGN KEY (StockSymbol) REFERENCES Stocks(StockSymbol) ON DELETE CASCADE,
    FOREIGN KEY (TransactionTypeID) REFERENCES TransactionTypes(TransactionTypeID) ON DELETE RESTRICT
);
```

4. Create the stored procedures and triggers (see [Database Operations](#database-operations))

5. Insert initial data:

```sql
-- Insert user roles
INSERT INTO UserRoles (RoleName) VALUES ('Admin'), ('Trader');

-- Insert transaction types
INSERT INTO TransactionTypes (TypeName) VALUES ('BUY'), ('SELL');

-- Insert stock sectors
INSERT INTO StockSectors (SectorName) VALUES 
    ('Technology'), ('Finance'), ('Healthcare'), ('Energy'), ('Consumer Goods');

-- Insert sample stocks
INSERT INTO Stocks (StockSymbol, CompanyName, SectorID) VALUES 
    ('AAPL', 'Apple Inc.', 1),
    ('GOOGL', 'Alphabet Inc.', 1),
    ('JPM', 'JPMorgan Chase', 2),
    ('JNJ', 'Johnson & Johnson', 3);
```

### Step 5: Configure Database Connection

Create a `config.php` file in the project root (or update existing connection file) with your database credentials:

```php
<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Your MySQL password
define('DB_NAME', 'tradesense');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
```

### Step 6: Access the Application

1. Open your web browser
2. Navigate to `http://localhost/TradeSense/login.html`
3. Register a new account or login if you already have one

## Project Structure

```
TradeSense/
├── login.html              # User login page
├── login.php              # Login authentication handler
├── register.html          # User registration page
├── register.php           # Registration handler
├── Dashboard.php          # Main dashboard after login
├── Top-stocks.php         # Stock listing and management
├── config.php             # Database configuration (create this)
├── css/                   # Stylesheets directory
├── js/                    # JavaScript files directory
└── README.md              # Project documentation
```

## Usage

### User Registration

1. Navigate to `http://localhost/TradeSense/register.html`
2. Fill in the registration form:
   - Username (must be unique)
   - Email address (must be valid format)
   - Password (must contain at least one number and one special character)
   - Confirm password
3. Click "Register" or "Sign Up"
4. Upon successful registration, you'll be redirected to the login page

### Buying Stocks

1. Log in to your account
2. Navigate to the stock catalog
3. Select a stock symbol
4. Enter the quantity to purchase
5. Enter the transaction price
6. Click "Buy Stock"

The system will:
- Record the transaction in the Transactions table
- Update or create a portfolio entry
- Calculate total investment
- Apply any transaction fees

### Selling Stocks

1. Log in to your account
2. Navigate to your portfolio
3. Select a stock to sell
4. Enter the quantity to sell
5. Enter the transaction price
6. Click "Sell Stock"

The system will:
- Validate that you own sufficient quantity
- Record the transaction
- Update portfolio quantity
- Remove the stock from portfolio if quantity reaches zero

### Viewing Portfolio

1. Log in to your account
2. Navigate to "My Portfolio"
3. View all current holdings with:
   - Stock symbol and company name
   - Quantity owned
   - Purchase price
   - Total investment value

### Transaction History

1. Log in to your account
2. Navigate to "Transaction History"
3. View all past transactions with:
   - Transaction type (BUY/SELL)
   - Stock symbol
   - Quantity and price
   - Transaction fees
   - Status and timestamp

## API Documentation

### PHP Backend Endpoints

The application uses PHP scripts to handle server-side operations. Below are the main endpoints:

#### User Authentication

**login.php**
- **Method**: POST
- **Parameters**: 
  - `email` (string): User's email
  - `password` (string): User's password
- **Returns**: Redirects to Dashboard.php on success, error message on failure
- **Session**: Creates session variables for authenticated user

**register.php**
- **Method**: POST
- **Parameters**:
  - `username` (string): Unique username
  - `email` (string): Valid email address
  - `password` (string): Password meeting requirements
- **Validation**:
  - Email format validation
  - Password strength validation (via database trigger)
  - Duplicate username/email check
- **Returns**: Success redirect or error message

### Database Operations in PHP

#### User Registration Example

```php
<?php
// Example registration handler
$username = $_POST['username'];
$email = $_POST['email'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);
$role_id = 2; // Default to Trader role

$sql = "INSERT INTO Users (Username, Email, Password, RoleID) 
        VALUES (?, ?, ?, ?)";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssi", $username, $email, $password, $role_id);

if ($stmt->execute()) {
    // Registration successful
    header("Location: login.html");
} else {
    // Handle error
    echo "Error: " . $stmt->error;
}
?>
```

#### User Authentication Example

```php
<?php
session_start();

$email = $_POST['email'];
$password = $_POST['password'];

$sql = "SELECT UserID, Username, Password FROM Users WHERE Email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if (password_verify($password, $row['Password'])) {
        $_SESSION['user_id'] = $row['UserID'];
        $_SESSION['username'] = $row['Username'];
        header("Location: Dashboard.php");
    } else {
        echo "Invalid credentials";
    }
}
?>
```

### Stock Operations

#### Get Available Stocks

```php
<?php
function getAvailableStocks($conn) {
    $sql = "SELECT StockSymbol, CompanyName, s.SectorName 
            FROM Stocks st
            LEFT JOIN StockSectors s ON st.SectorID = s.SectorID
            ORDER BY CompanyName";
    
    $result = $conn->query($sql);
    $stocks = array();
    
    while ($row = $result->fetch_assoc()) {
        $stocks[] = $row;
    }
    
    return $stocks;
}
?>
```

#### Buy Stock (Using Stored Procedure)

```php
<?php
function buyStock($conn, $user_id, $stock_symbol, $quantity, $price) {
    $sql = "CALL BuyStock(?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isid", $user_id, $stock_symbol, $quantity, $price);
    
    if ($stmt->execute()) {
        return true;
    } else {
        return false;
    }
}
?>
```

#### Sell Stock

```php
<?php
function sellStock($conn, $user_id, $stock_symbol, $quantity, $price) {
    // Get SELL transaction type ID
    $type_sql = "SELECT TransactionTypeID FROM TransactionTypes WHERE TypeName = 'SELL'";
    $type_result = $conn->query($type_sql);
    $type_row = $type_result->fetch_assoc();
    $sell_type_id = $type_row['TransactionTypeID'];
    
    // Insert transaction (triggers will handle validation and portfolio update)
    $sql = "INSERT INTO Transactions 
            (UserID, StockSymbol, Quantity, TransactionTypeID, TransactionPrice, Status) 
            VALUES (?, ?, ?, ?, ?, 'Completed')";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isiid", $user_id, $stock_symbol, $quantity, $sell_type_id, $price);
    
    if ($stmt->execute()) {
        return true;
    } else {
        return "Error: " . $stmt->error;
    }
}
?>
```

### Portfolio Operations

#### Get User Portfolio

```php
<?php
function getUserPortfolio($conn, $user_id) {
    $sql = "SELECT StockSymbol, CompanyName, Quantity, 
                   PurchasePrice, TotalInvestment
            FROM PortfolioView
            WHERE UserID = ?
            ORDER BY TotalInvestment DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $portfolio = array();
    while ($row = $result->fetch_assoc()) {
        $portfolio[] = $row;
    }
    
    return $portfolio;
}
?>
```

#### Get Transaction History

```php
<?php
function getTransactionHistory($conn, $user_id) {
    $sql = "SELECT t.TransactionID, t.StockSymbol, s.CompanyName,
                   t.Quantity, tt.TypeName, t.TransactionPrice,
                   t.TransactionFee, t.Status, t.Date
            FROM Transactions t
            JOIN Stocks s ON t.StockSymbol = s.StockSymbol
            JOIN TransactionTypes tt ON t.TransactionTypeID = tt.TransactionTypeID
            WHERE t.UserID = ?
            ORDER BY t.Date DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $transactions = array();
    while ($row = $result->fetch_assoc()) {
        $transactions[] = $row;
    }
    
    return $transactions;
}
?>
```

## Database Operations

### Stored Procedures

#### BuyStock Procedure

This procedure handles the complete buy transaction workflow:

```sql
DELIMITER //
CREATE PROCEDURE BuyStock (
    IN p_UserID INT,
    IN p_StockSymbol VARCHAR(10),
    IN p_Quantity INT,
    IN p_TransactionPrice DECIMAL(10,2)
)
BEGIN
    DECLARE v_Exists INT;
    
    -- Check if stock already in portfolio
    SELECT COUNT(*) INTO v_Exists
    FROM Portfolio
    WHERE UserID = p_UserID AND StockSymbol = p_StockSymbol;
    
    -- Insert transaction record
    INSERT INTO Transactions (UserID, StockSymbol, Quantity, TransactionTypeID, TransactionPrice)
    VALUES (p_UserID, p_StockSymbol, p_Quantity, 1, p_TransactionPrice);
    
    IF v_Exists > 0 THEN
        -- Update existing portfolio entry
        UPDATE Portfolio
        SET Quantity = Quantity + p_Quantity
        WHERE UserID = p_UserID AND StockSymbol = p_StockSymbol;
    ELSE
        -- Insert new portfolio entry
        INSERT INTO Portfolio (UserID, StockSymbol, Quantity, PurchasePrice)
        VALUES (p_UserID, p_StockSymbol, p_Quantity, p_TransactionPrice);
    END IF;
END;
//
DELIMITER ;
```

**Workflow:**
1. Checks if the stock already exists in user's portfolio
2. Records the transaction in Transactions table
3. Either updates existing portfolio quantity or creates new portfolio entry
4. Maintains data consistency through transaction semantics

### Triggers

#### User Input Validation Trigger

Validates email format and password requirements before user creation:

```sql
DELIMITER //
CREATE OR REPLACE TRIGGER validate_user_input
BEFORE INSERT ON Users
FOR EACH ROW
BEGIN
    IF NEW.Email NOT REGEXP '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid email format';
    END IF;
    
    IF NEW.Password NOT REGEXP '[0-9]' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Password must include at least one number';
    END IF;
    
    IF NEW.Password NOT REGEXP '[^a-zA-Z0-9]' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Password must include at least one special character';
    END IF;
END;
//
DELIMITER ;
```

#### Pre-Sell Transaction Validation

Prevents selling more shares than owned:

```sql
DELIMITER //
CREATE TRIGGER before_sell_transaction 
BEFORE INSERT ON Transactions
FOR EACH ROW
BEGIN
    DECLARE sell_type_id INT;
    DECLARE available_quantity INT;
    
    SELECT TransactionTypeID INTO sell_type_id 
    FROM TransactionTypes 
    WHERE TypeName = 'SELL';
    
    IF NEW.TransactionTypeID = sell_type_id THEN
        SELECT IFNULL(Quantity, 0) INTO available_quantity
        FROM Portfolio
        WHERE UserID = NEW.UserID 
        AND StockSymbol = NEW.StockSymbol;
        
        IF NEW.Quantity > available_quantity THEN
            SIGNAL SQLSTATE '45000' 
            SET MESSAGE_TEXT = 'Cannot sell more shares than you own';
        END IF;
    END IF;
END//
DELIMITER ;
```

#### Post-Sell Transaction Update

Automatically updates portfolio after successful sale:

```sql
DELIMITER //
CREATE TRIGGER after_sell_transaction 
AFTER INSERT ON Transactions
FOR EACH ROW
BEGIN
    DECLARE sell_type_id INT;
    
    SELECT TransactionTypeID INTO sell_type_id 
    FROM TransactionTypes 
    WHERE TypeName = 'SELL';
    
    IF NEW.TransactionTypeID = sell_type_id AND NEW.Status = 'Completed' THEN
        -- Update the user's portfolio
        UPDATE Portfolio
        SET Quantity = Quantity - NEW.Quantity
        WHERE UserID = NEW.UserID 
        AND StockSymbol = NEW.StockSymbol;
        
        -- Remove stock from portfolio if quantity becomes 0
        DELETE FROM Portfolio 
        WHERE UserID = NEW.UserID 
        AND StockSymbol = NEW.StockSymbol 
        AND Quantity <= 0;
    END IF;
END//
DELIMITER ;
```

### Views

#### Portfolio View

Simplified portfolio query with calculated values:

```sql
CREATE VIEW PortfolioView AS
SELECT 
    p.UserID,
    p.StockSymbol, 
    s.CompanyName, 
    p.Quantity, 
    p.PurchasePrice,
    (p.Quantity * p.PurchasePrice) AS TotalInvestment
FROM 
    Portfolio p 
    INNER JOIN Stocks s ON p.StockSymbol = s.StockSymbol;
```

This view provides:
- User identification
- Stock details with company names
- Quantity and purchase price
- Calculated total investment per holding

## Security

### Password Security

- Passwords are hashed using PHP's `password_hash()` function with PASSWORD_DEFAULT algorithm (bcrypt)
- Password verification using `password_verify()` for secure authentication
- Minimum password requirements enforced at database level:
  - Must contain at least one numeric character
  - Must contain at least one special character
- Password validation occurs before insertion via database trigger
- Never store plain-text passwords

### Input Validation

- Email format validation using regular expressions (both client-side and database trigger)
- SQL injection prevention through prepared statements with parameterized queries
- XSS prevention through proper output escaping
- Type checking for all numeric inputs
- Range validation for quantities and prices
- CSRF protection through session tokens (recommended implementation)

### Access Control

- Session-based authentication using PHP sessions
- Role-based access control through UserRoles table
- Foreign key constraints prevent unauthorized data access
- Cascade delete ensures data cleanup for removed users
- Restrict delete on reference tables prevents accidental data loss
- Session timeout for security (recommended: 30 minutes of inactivity)

### Transaction Integrity

- ACID properties maintained through MySQL's InnoDB engine
- Triggers ensure business rules are enforced
- Check constraints prevent invalid data states
- Unique constraints prevent duplicate entries

## Contributing

Contributions are welcome. Please follow these guidelines:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/YourFeature`)
3. Commit your changes with clear messages
4. Ensure all database constraints are maintained
5. Test thoroughly with various scenarios
6. Submit a pull request with detailed description

### Code Standards

- Follow PSR-12 coding standards for PHP
- Use meaningful variable and function names
- Comment complex database queries
- Document all stored procedures and triggers
- Maintain consistent indentation in SQL and PHP code
- Use prepared statements for all database queries
- Implement proper error handling and logging


## License

This project is licensed under the MIT License - see the LICENSE file for details.

---

**Note**: This project was developed as part of a Database Systems course mini-project. It demonstrates practical implementation of database design principles, normalization, stored procedures, triggers, and real-world application development.
