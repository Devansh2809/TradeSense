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
- [References](#references)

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
- **Programming Language**: Python 3.x
- **Database Connector**: mysql-connector-python
- **Web Framework**: Flask (for API endpoints)

#### Frontend
- **UI Framework**: Tkinter (Desktop Application)
- **Styling**: Custom CSS-like configurations

#### Database Features
- **Stored Procedures**: Automated buy/sell operations
- **Triggers**: Input validation, transaction validation, portfolio updates
- **Views**: Simplified portfolio querying
- **Constraints**: Foreign keys, unique constraints, check constraints

### System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                     Client Layer                             │
│                 (Tkinter Desktop UI)                         │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       │ User Actions
                       ▼
┌─────────────────────────────────────────────────────────────┐
│                 Application Layer                            │
│              (Python Business Logic)                         │
│  - User Authentication                                       │
│  - Transaction Management                                    │
│  - Portfolio Queries                                         │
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

- Python 3.8 or higher
- MySQL Server 8.0 or higher
- pip package manager

### Step 1: Clone the Repository

```bash
git clone https://github.com/Devansh2809/TradeSense.git
cd TradeSense
```

### Step 2: Install Dependencies

```bash
pip install mysql-connector-python
```

### Step 3: Database Setup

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

### Step 4: Configure Database Connection

Update the database connection details in your Python application:

```python
db_config = {
    'host': 'localhost',
    'user': 'your_username',
    'password': 'your_password',
    'database': 'tradesense'
}
```

### Step 5: Run the Application

```bash
python main.py
```

## Usage

### User Registration

1. Launch the application
2. Click on "Register" or "Sign Up"
3. Enter username, email, and password
   - Password must contain at least one number
   - Password must contain at least one special character
   - Email must be in valid format
4. Select user role (if applicable)
5. Submit registration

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

### User Operations

#### Register User
```python
def register_user(username, email, password, role_id):
    """
    Registers a new user with validation.
    
    Args:
        username (str): Unique username
        email (str): Valid email address
        password (str): Password (must meet requirements)
        role_id (int): Reference to UserRoles table
    
    Returns:
        bool: True if successful, False otherwise
    
    Raises:
        ValueError: If validation fails
    """
```

#### Authenticate User
```python
def authenticate_user(email, password):
    """
    Authenticates user credentials.
    
    Args:
        email (str): User's email
        password (str): User's password
    
    Returns:
        tuple: (user_id, username) if successful, None otherwise
    """
```

### Stock Operations

#### Get Available Stocks
```python
def get_available_stocks():
    """
    Retrieves all available stocks.
    
    Returns:
        list: List of tuples (stock_symbol, company_name)
    """
```

#### Buy Stock
```python
def buy_stock(user_id, stock_symbol, quantity, price):
    """
    Executes a stock purchase using stored procedure.
    
    Args:
        user_id (int): User's ID
        stock_symbol (str): Stock to purchase
        quantity (int): Number of shares
        price (decimal): Price per share
    
    Returns:
        bool: True if successful
    """
```

#### Sell Stock
```python
def sell_stock(user_id, stock_symbol, quantity, price):
    """
    Executes a stock sale with validation.
    
    Args:
        user_id (int): User's ID
        stock_symbol (str): Stock to sell
        quantity (int): Number of shares
        price (decimal): Price per share
    
    Returns:
        bool: True if successful
    
    Raises:
        ValueError: If insufficient shares owned
    """
```

### Portfolio Operations

#### Get User Portfolio
```python
def get_user_portfolio(user_id):
    """
    Retrieves user's current portfolio using PortfolioView.
    
    Args:
        user_id (int): User's ID
    
    Returns:
        list: List of portfolio items with calculated values
    """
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

- Passwords are stored using hashing algorithms (implementation in application layer)
- Minimum password requirements enforced at database level:
  - Must contain at least one numeric character
  - Must contain at least one special character
- Password validation occurs before insertion via trigger

### Input Validation

- Email format validation using regular expressions
- SQL injection prevention through parameterized queries
- Type checking for all numeric inputs
- Range validation for quantities and prices

### Access Control

- Role-based access control through UserRoles table
- Foreign key constraints prevent unauthorized data access
- Cascade delete ensures data cleanup for removed users
- Restrict delete on reference tables prevents accidental data loss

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

- Follow PEP 8 for Python code
- Use meaningful variable and function names
- Comment complex database queries
- Document all stored procedures and triggers
- Maintain consistent indentation in SQL code


## License

This project is licensed under the MIT License - see the LICENSE file for details.

---

**Note**: This project was developed as part of a Database Systems course mini-project. It demonstrates practical implementation of database design principles, normalization, stored procedures, triggers, and real-world application development.
