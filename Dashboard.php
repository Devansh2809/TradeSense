<?php
// Start the session to access user information
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "tradesense";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get user's information
$userId = $_SESSION['user_id'];
$userQuery = "SELECT Username FROM Users WHERE UserID = ?";
$userStmt = $conn->prepare($userQuery);
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userData = $userResult->fetch_assoc();
$username = $userData['Username'];

// Get user's portfolio data using the view
$query = "SELECT StockSymbol, CompanyName, Quantity, PurchasePrice, TotalInvestment 
          FROM PortfolioView 
          WHERE UserID = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$portfolio = [];
while ($row = $result->fetch_assoc()) {
    $portfolio[] = $row;
}

// Process sell stock action if submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sell'])) {
    $stockSymbol = $_POST['stock_symbol'];
    $quantity = (int)$_POST['quantity'];
    $currentPrice = (float)$_POST['current_price'];
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Get transaction type ID for SELL
        $typeQuery = "SELECT TransactionTypeID FROM TransactionTypes WHERE TypeName = 'SELL'";
        $typeResult = $conn->query($typeQuery);
        $typeRow = $typeResult->fetch_assoc();
        $transactionTypeId = $typeRow['TransactionTypeID'];
        
        // Insert transaction record - the before_sell_transaction trigger will validate the quantity
        $transQuery = "INSERT INTO Transactions (UserID, StockSymbol, Quantity, TransactionTypeID, TransactionPrice, Status) 
                      VALUES (?, ?, ?, ?, ?, 'Completed')";
        $transStmt = $conn->prepare($transQuery);
        $transStmt->bind_param("isidi", $userId, $stockSymbol, $quantity, $transactionTypeId, $currentPrice);
        $transStmt->execute();
        
        // The after_sell_transaction trigger will handle updating the portfolio and removing stocks if quantity is 0
        
        // Commit transaction
        $conn->commit();
        
        // Redirect to refresh the page
        header("Location: dashboard.php?success=1");
        exit();
    } catch (mysqli_sql_exception $e) {
        // Rollback on error
        $conn->rollback();
        
        // Check for our custom error from the trigger
        if (strpos($e->getMessage(), 'Cannot sell more shares than you own') !== false) {
            $error = "Error: Cannot sell more shares than you own.";
        } else {
            $error = "Transaction failed: " . $e->getMessage();
        }
    } catch (Exception $e) {
        // Rollback on any other errors
        $conn->rollback();
        $error = "Transaction failed: " . $e->getMessage();
    }
}


$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TradeSense - Portfolio</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --background: 222.2 84% 4.9%;
      --foreground: 210 40% 98%;
      --card: 222.2 84% 4.9%;
      --card-foreground: 210 40% 98%;
      --primary: 160 84% 39%;
      --primary-foreground: 210 40% 98%;
      --secondary: 217.2 32.6% 17.5%;
      --secondary-foreground: 210 40% 98%;
      --muted: 217.2 32.6% 17.5%;
      --muted-foreground: 215 20.2% 65.1%;
      --accent: 160 84% 39%;
      --accent-foreground: 210 40% 98%;
      --destructive: 0 62.8% 30.6%;
      --destructive-foreground: 210 40% 98%;
      --border: 217.2 32.6% 17.5%;
      --radius: 0.5rem;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Inter', sans-serif;
    }

    body {
      background: linear-gradient(to bottom right, #0f172a, #1e293b);
      color: hsl(var(--foreground));
      min-height: 100vh;
    }

    .container {
      max-width: 1280px;
      margin: 0 auto;
      padding: 1.5rem;
    }

    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 2rem;
      padding-bottom: 1rem;
      border-bottom: 1px solid rgba(51, 65, 85, 0.5);
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .brand-icon {
      color: #10b981;
      width: 32px;
      height: 32px;
    }

    .brand-name {
      background: linear-gradient(to right, #10b981, #14b8a6);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      font-size: 1.5rem;
      font-weight: 700;
    }

    .nav-actions {
      display: flex;
      gap: 1rem;
      align-items: center;
    }

    .user-greeting {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      margin-right: 1rem;
      font-size: 0.875rem;
      color: hsl(var(--muted-foreground));
    }

    .username {
      font-weight: 600;
      color: hsl(var(--foreground));
    }

    .user-avatar {
      background-color: rgba(51, 65, 85, 0.5);
      border-radius: 50%;
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: hsl(var(--primary));
      font-weight: 600;
    }

    .button {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.5rem 1rem;
      background-color: transparent;
      border: 1px solid hsl(var(--border));
      border-radius: var(--radius);
      color: hsl(var(--foreground));
      font-size: 0.875rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .button-primary {
      background-color: hsl(var(--primary));
      border-color: hsl(var(--primary));
      color: hsl(var(--primary-foreground));
    }

    .button-primary:hover {
      opacity: 0.9;
    }

    .button-outline {
      border-color: hsl(var(--border));
    }

    .button-outline:hover {
      background-color: rgba(51, 65, 85, 0.2);
    }

    .button-destructive {
      background-color: hsl(var(--destructive));
      border-color: hsl(var(--destructive));
      color: hsl(var(--destructive-foreground));
    }

    .button-destructive:hover {
      opacity: 0.9;
    }

    /* My Portfolio Styles */
    .portfolio-section {
      margin-bottom: 2rem;
    }

    .portfolio-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1rem;
    }

    .portfolio-title {
      font-size: 1.25rem;
      font-weight: 600;
    }

    .portfolio-value {
      font-size: 1rem;
    }

    .portfolio-value-amount {
      font-size: 1.125rem;
      font-weight: 600;
      margin-left: 0.5rem;
    }

    .card {
      background-color: rgba(30, 41, 59, 0.5);
      border: 1px solid #334155;
      border-radius: var(--radius);
      overflow: hidden;
    }

    .card-header {
      padding: 1rem;
      border-bottom: 1px solid rgba(51, 65, 85, 0.5);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .card-title {
      font-size: 1.125rem;
      font-weight: 600;
    }

    .card-subtitle {
      font-size: 0.875rem;
      color: hsl(var(--muted-foreground));
    }

    /* Portfolio Table Styles */
    .table-container {
      overflow-x: auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    thead {
      background-color: rgba(15, 23, 42, 0.3);
    }

    th {
      padding: 0.75rem 1rem;
      text-align: left;
      font-size: 0.75rem;
      font-weight: 500;
      color: hsl(var(--muted-foreground));
      text-transform: uppercase;
    }

    td {
      padding: 1rem;
      border-top: 1px solid rgba(51, 65, 85, 0.5);
      font-size: 0.875rem;
    }

    .table-row {
      transition: background-color 0.15s ease;
    }

    .table-row:hover {
      background-color: rgba(51, 65, 85, 0.3);
    }

    .stock-info {
      display: flex;
      flex-direction: column;
    }

    .stock-symbol {
      font-weight: 600;
    }

    .stock-fullname {
      font-size: 0.75rem;
      color: hsl(var(--muted-foreground));
    }

    .stock-quantity {
      font-variant-numeric: tabular-nums;
    }

    .stock-price {
      font-weight: 500;
      font-variant-numeric: tabular-nums;
    }

    .positive {
      color: #10b981;
    }

    .negative {
      color: #ef4444;
    }

    .sell-control {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .quantity-input {
      width: 60px;
      padding: 0.25rem 0.5rem;
      background-color: rgba(51, 65, 85, 0.3);
      border: 1px solid #334155;
      border-radius: var(--radius);
      color: hsl(var(--foreground));
      font-size: 0.875rem;
      text-align: center;
    }

    .success-message {
      background-color: rgba(16, 185, 129, 0.2);
      color: #10b981;
      padding: 1rem;
      border-radius: var(--radius);
      margin-bottom: 1rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .error-message {
      background-color: rgba(239, 68, 68, 0.2);
      color: #ef4444;
      padding: 1rem;
      border-radius: var(--radius);
      margin-bottom: 1rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
  </style>
</head>
<body>
  <div class="container">
    <header>
      <div class="brand">
        <svg class="brand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"></polyline>
          <polyline points="16 7 22 7 22 13"></polyline>
        </svg>
        <h1 class="brand-name">TradeSense</h1>
      </div>
      
      <div class="nav-actions">
        <div class="user-greeting">
          <div class="user-avatar">
            <?php echo strtoupper(substr($username, 0, 1)); ?>
          </div>
          <span>Welcome, <span class="username"><?php echo htmlspecialchars($username); ?></span></span>
        </div>
        
        <a href="Top-stocks.php" class="button button-primary">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Buy Stock
        </a>
        <a href="login.html" class="button button-outline">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
          Logout
        </a>
      </div>
    </header>

    <?php if (isset($_GET['success'])): ?>
    <div class="success-message">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
        <polyline points="22 4 12 14.01 9 11.01"></polyline>
      </svg>
      Stock sold successfully!
    </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
    <div class="error-message">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="12" y1="8" x2="12" y2="12"></line>
        <line x1="12" y1="16" x2="12.01" y2="16"></line>
      </svg>
      <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <!-- My Portfolio Section -->
    <section class="portfolio-section">
      <div class="portfolio-header">
        <h2 class="portfolio-title">My Portfolio</h2>
        <div class="portfolio-value">
          Total Value: <span class="portfolio-value-amount" id="total-portfolio-value">Calculating...</span>
        </div>
      </div>
      
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">My Stocks</h3>
          <div class="card-subtitle">Updated just now</div>
        </div>
        
        <div class="table-container">
          <table>
            <thead>
              <tr>
                <th>Stock</th>
                <th>Quantity</th>
                <th>Buy Price</th>
                <th>Current Price</th>
                <th>Profit/Loss</th>
                <th>Sell</th>
              </tr>
            </thead>
            <tbody id="portfolio-tbody">
              <?php if (empty($portfolio)): ?>
                <tr>
                  <td colspan="6" style="text-align: center; padding: 2rem;">
                    You don't have any stocks in your portfolio. 
                    <a href="Top-stocks.php" style="color: #10b981; text-decoration: none; margin-left: 0.5rem;">Buy some stocks</a>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($portfolio as $stock): ?>
                  <tr class="table-row" data-symbol="<?php echo htmlspecialchars($stock['StockSymbol']); ?>" data-quantity="<?php echo htmlspecialchars($stock['Quantity']); ?>" data-buy-price="<?php echo htmlspecialchars($stock['PurchasePrice']); ?>">
                    <td>
                      <div class="stock-info">
                        <span class="stock-symbol"><?php echo htmlspecialchars($stock['StockSymbol']); ?></span>
                        <span class="stock-fullname"><?php echo htmlspecialchars($stock['CompanyName']); ?></span>
                      </div>
                    </td>
                    <td class="stock-quantity"><?php echo htmlspecialchars($stock['Quantity']); ?></td>
                    <td class="stock-price">$<?php echo htmlspecialchars(number_format($stock['PurchasePrice'], 2)); ?></td>
                    <td class="stock-price current-price">Loading...</td>
                    <td class="profit-loss">Calculating...</td>
                    <td>
                      <form method="post" action="" class="sell-form">
                        <input type="hidden" name="stock_symbol" value="<?php echo htmlspecialchars($stock['StockSymbol']); ?>">
                        <input type="hidden" name="current_price" class="current-price-input" value="">
                        <div class="sell-control">
                          <input type="number" name="quantity" class="quantity-input" min="1" max="<?php echo htmlspecialchars($stock['Quantity']); ?>" value="1" required>
                          <button type="submit" name="sell" class="button button-destructive">Sell</button>
                        </div>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Function to generate random stock prices (simulating real-time data)
      function generateRandomPrice(basePrice) {
        // Generate a random fluctuation between -5% and +5% of the base price
        const fluctuation = basePrice * (Math.random() * 0.1 - 0.05);
        return basePrice + fluctuation;
      }

      // Get all stock rows
      const stockRows = document.querySelectorAll('.table-row');
      let totalPortfolioValue = 0;

      // Update each stock with a random current price
      stockRows.forEach(row => {
        const stockSymbol = row.dataset.symbol;
        const quantity = parseInt(row.dataset.quantity);
        const buyPrice = parseFloat(row.dataset.buyPrice);
        
        // Generate a random current price
        const currentPrice = generateRandomPrice(buyPrice);
        const formattedCurrentPrice = currentPrice.toFixed(2);
        
        // Calculate profit/loss
        const profitLoss = (currentPrice - buyPrice) * quantity;
        const profitLossPercentage = ((currentPrice - buyPrice) / buyPrice) * 100;
        
        // Update the current price cell
        const currentPriceCell = row.querySelector('.current-price');
        currentPriceCell.textContent = `$${formattedCurrentPrice}`;
        
        // Update hidden input for form submission
        const currentPriceInput = row.querySelector('.current-price-input');
        currentPriceInput.value = formattedCurrentPrice;
        
        // Update the profit/loss cell
        const profitLossCell = row.querySelector('.profit-loss');
        profitLossCell.textContent = `${profitLoss >= 0 ? '+' : ''}$${profitLoss.toFixed(2)} (${profitLossPercentage.toFixed(2)}%)`;
        profitLossCell.className = profitLoss >= 0 ? 'profit-loss positive' : 'profit-loss negative';
        
        // Add to total portfolio value
        totalPortfolioValue += currentPrice * quantity;
      });

      // Update total portfolio value
      const totalValueElement = document.getElementById('total-portfolio-value');
      totalValueElement.textContent = `$${totalPortfolioValue.toFixed(2)}`;
      totalValueElement.className = 'portfolio-value-amount ' + (totalPortfolioValue >= 0 ? 'positive' : 'negative');
    });
  </script>
</body>
</html>