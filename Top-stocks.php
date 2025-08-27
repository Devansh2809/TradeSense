<?php
session_start(); 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "tradesense";
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Process stock purchase if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["stockSymbol"])) {
    $userID = intval($_SESSION['user_id']);
    $symbol = $_POST["stockSymbol"];
    $quantity = intval($_POST["quantity"]);
    $price = floatval($_POST["price"]);

    $stmt = $conn->prepare("CALL BuyStock(?, ?, ?, ?)");
    $stmt->bind_param("isid", $userID, $symbol, $quantity, $price);

    $purchaseResult = $stmt->execute();
    $stmt->close();
    
    // We'll use this variable to show a notification
    $purchaseMessage = $purchaseResult 
        ? "Successfully purchased {$quantity} shares of {$symbol}"
        : "Failed to purchase stock";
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

$sql = "SELECT StockSymbol, CompanyName FROM Stocks";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TradeSense</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Inter', sans-serif;
    }
    body {
      min-height: 100vh;
      background: linear-gradient(to bottom right, #0f172a, #1e293b);
      color: #f8fafc;
    }
    .dashboard {
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }
    header {
      position: sticky;
      top: 0;
      z-index: 50;
      background-color: rgba(15, 23, 42, 0.8);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid rgba(51, 65, 85, 0.4);
      padding: 1rem 0;
    }
    .header-container {
      max-width: 1280px;
      margin: 0 auto;
      padding: 0 1rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .brand-icon {
      color: #10b981;
      width: 24px;
      height: 24px;
    }
    .brand-name {
      background: linear-gradient(to right, #10b981, #14b8a6);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      font-size: 1.25rem;
    }
    .dashboard-button {
      background: linear-gradient(to right, #10b981, #14b8a6);
      color: white;
      border: none;
      border-radius: 8px;
      padding: 0.5rem 1.25rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.2s ease;
      text-decoration: none;
      display: inline-block;
    }
    .dashboard-button:hover {
      opacity: 0.9;
      transform: translateY(-1px);
    }
    .user-info {
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    .user-greeting {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .user-avatar {
      background-color: rgba(51, 65, 85, 0.5);
      border-radius: 50%;
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #10b981;
      font-weight: 600;
    }
    .username {
      color: #f1f5f9;
      font-weight: 500;
    }
    .stock-list {
      max-width: 1000px;
      margin: 2rem auto;
      padding: 0 1rem;
    }
    .stock {
      background-color: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 12px;
      padding: 1rem;
      margin-bottom: 1rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .stock-info {
      flex: 1;
    }
    .stock h2 {
      font-size: 1.2rem;
      color: #f1f5f9;
    }
    .stock p {
      font-size: 0.95rem;
      color: #cbd5e1;
    }
    .buy-button {
      background: linear-gradient(to right, #10b981, #14b8a6);
      color: white;
      border: none;
      border-radius: 8px;
      padding: 0.5rem 1.25rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.2s ease;
      margin-left: 1rem;
    }
    .buy-button:hover {
      opacity: 0.9;
      transform: translateY(-1px);
    }
    /* Modal Styles */
    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.5);
      z-index: 100;
      backdrop-filter: blur(4px);
    }
    .modal-content {
      position: relative;
      background-color: #1e293b;
      margin: 10% auto;
      padding: 25px;
      border-radius: 12px;
      border: 1px solid rgba(255, 255, 255, 0.1);
      width: 90%;
      max-width: 400px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
    }
    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    .modal-title {
      font-size: 1.2rem;
      font-weight: 600;
      color: #f1f5f9;
    }
    .close-button {
      color: #94a3b8;
      background: none;
      border: none;
      font-size: 1.5rem;
      cursor: pointer;
      transition: color 0.2s;
    }
    .close-button:hover {
      color: #f1f5f9;
    }
    .form-group {
      margin-bottom: 20px;
    }
    .form-group label {
      display: block;
      margin-bottom: 5px;
      color: #cbd5e1;
      font-size: 0.95rem;
    }
    .form-control {
      width: 100%;
      padding: 10px;
      border-radius: 8px;
      background-color: #0f172a;
      border: 1px solid rgba(255, 255, 255, 0.1);
      color: #f1f5f9;
    }
    .form-control:focus {
      outline: none;
      border-color: #10b981;
    }
    .confirm-button {
      background: linear-gradient(to right, #10b981, #14b8a6);
      color: white;
      border: none;
      border-radius: 8px;
      padding: 10px 20px;
      width: 100%;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    .confirm-button:hover {
      opacity: 0.9;
    }
    .stock-price {
      font-weight: 600;
      font-size: 1rem;
      color: #f1f5f9;
      margin-bottom: 5px;
    }
    .total-amount {
      margin-top: 10px;
      font-weight: 500;
      color: #10b981;
    }
    /* Notification */
    .notification {
      position: fixed;
      top: 80px;
      right: 20px;
      background-color: rgba(16, 185, 129, 0.9);
      color: white;
      padding: 12px 20px;
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
      z-index: 1000;
      transition: all 0.3s ease;
      animation: slideIn 0.3s forwards;
    }
    .notification.error {
      background-color: rgba(239, 68, 68, 0.9);
    }
    @keyframes slideIn {
      from {
        transform: translateX(100%);
        opacity: 0;
      }
      to {
        transform: translateX(0);
        opacity: 1;
      }
    }
    @keyframes fadeOut {
      from {
        opacity: 1;
      }
      to {
        opacity: 0;
      }
    }
  </style>
</head>
<body>
  <div class="dashboard">
    <header>
      <div class="header-container">
        <div class="brand">
          <svg class="brand-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M11 11V5a1 1 0 112 0v6h6a1 1 0 110 2h-6v6a1 1 0 11-2 0v-6H5a1 1 0 110-2h6z" />
          </svg>
          <span class="brand-name">TradeSense</span>
        </div>
        <div class="user-info">
          <div class="user-greeting">
            <div class="user-avatar">
              <?php echo strtoupper(substr($username, 0, 1)); ?>
            </div>
            <span class="username"><?php echo htmlspecialchars($username); ?></span>
          </div>
          <a href="dashboard.php" class="dashboard-button">Dashboard</a>
        </div>
      </div>
    </header>
    
    <?php if (isset($purchaseMessage)): ?>
    <div id="notification" class="notification <?php echo strpos($purchaseMessage, 'Failed') !== false ? 'error' : ''; ?>">
      <?php echo htmlspecialchars($purchaseMessage); ?>
    </div>
    <script>
      setTimeout(function() {
        const notification = document.getElementById('notification');
        notification.style.animation = 'fadeOut 0.5s forwards';
        setTimeout(function() {
          notification.style.display = 'none';
        }, 500);
      }, 5000);
    </script>
    <?php endif; ?>
    
    <main class="stock-list">
      <?php
      if ($result->num_rows > 0) {
          while ($row = $result->fetch_assoc()) {
              $currentPrice = rand(5000, 150000) / 100;
              $priceChange = rand(-500, 500) / 100;
              $previousPrice = $currentPrice - $priceChange;
              $percentChange = ($priceChange / $previousPrice) * 100;
              $symbol = $row['StockSymbol'];
              $company = htmlspecialchars($row['CompanyName'], ENT_QUOTES);
              
              echo "<div class='stock'>";
              echo "<div class='stock-info'>";
              echo "<h2>{$row['CompanyName']} ({$symbol})</h2>";
              echo "<p>Price: \$" . number_format($currentPrice, 2) . "</p>";
              echo "<p>Change: " . ($priceChange >= 0 ? "+" : "") . number_format($priceChange, 2) .
                   " (" . number_format($percentChange, 2) . "%)</p>";
              echo "</div>";
              echo "<button class='buy-button' onclick='openBuyModal(\"{$symbol}\", \"{$company}\", {$currentPrice})'>Buy</button>";
              echo "</div>";
          }
      } else {
          echo "<p>No stocks found in the database.</p>";
      }
      ?>
    </main>
  </div>

  <!-- Buy Modal -->
  <div id="buyModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="modalTitle" class="modal-title">Buy Stock</h3>
        <button class="close-button" onclick="closeBuyModal()">&times;</button>
      </div>
      <div id="modalBody">
        <div class="stock-price">
          Current Price: $<span id="modalPrice">0.00</span>
        </div>
        <form id="purchaseForm" method="post" action="">
          <input type="hidden" id="stockSymbol" name="stockSymbol" value="">
          <input type="hidden" id="price" name="price" value="">
          
          <div class="form-group">
            <label for="quantity">Quantity:</label>
            <input type="number" id="quantity" name="quantity" class="form-control" value="1" min="1" onchange="updateTotal()" oninput="updateTotal()">
          </div>
          
          <div class="total-amount">
            Total: $<span id="totalAmount">0.00</span>
          </div>
          
          <div class="form-group" style="margin-top: 20px;">
            <button type="submit" class="confirm-button">Confirm Purchase</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    let currentSymbol = '';
    let currentCompany = '';
    let currentPrice = 0;
    
    // Open the buy modal
    function openBuyModal(symbol, company, price) {
      currentSymbol = symbol;
      currentCompany = company;
      currentPrice = price;
      
      document.getElementById('modalTitle').innerText = `Buy ${symbol}`;
      document.getElementById('modalPrice').innerText = price.toFixed(2);
      document.getElementById('quantity').value = 1;
      
      // Set form hidden values
      document.getElementById('stockSymbol').value = symbol;
      document.getElementById('price').value = price.toFixed(2);
      
      updateTotal();
      document.getElementById('buyModal').style.display = 'block';
    }
    
    // Close the buy modal
    function closeBuyModal() {
      document.getElementById('buyModal').style.display = 'none';
    }
    
    // Update the total amount based on quantity
    function updateTotal() {
      const quantity = parseInt(document.getElementById('quantity').value) || 0;
      const total = quantity * currentPrice;
      document.getElementById('totalAmount').innerText = total.toFixed(2);
    }
    
    // Close the modal when clicking outside of it
    window.onclick = function(event) {
      const modal = document.getElementById('buyModal');
      if (event.target == modal) {
        closeBuyModal();
      }
    }
  </script>
</body>
</html>