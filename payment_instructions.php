<?php
include 'includes/header.php';
include 'includes/db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_query = $conn->query("SELECT full_name, account_type, package_name, payment_status FROM users WHERE id='$user_id'");
$user = $user_query->fetch_assoc();

if (!$user || $user['payment_status'] != 'pending') {
    // If user is verified or not pending, send them home
    header('Location: index.php');
    exit;
}

// Get package price
$package_name = $user['package_name'];
$price = 0;
$pkg_query = $conn->query("SELECT price FROM subscription_packages WHERE name='$package_name'");
if ($pkg_query && $pkg_query->num_rows > 0) {
    $price = $pkg_query->fetch_assoc()['price'];
}

// Payment Details Placeholders
$bank_name = "Commercial Bank of Ceylon";
$account_name = "Adabera Pvt Ltd";
$account_number = "1234567890";
$branch = "Colombo Main";

// WhatsApp Number Placeholder
$whatsapp_number = "94700000000"; // include country code without '+'
$whatsapp_msg = urlencode("Hello Adabera,\n\nI just registered for the Business ".$package_name." package.\nMy name is ".$user['full_name'].".\nHere is my payment slip:");
$whatsapp_link = "https://wa.me/{$whatsapp_number}?text={$whatsapp_msg}";

?>

<style>
.payment-container {
    max-width: 600px;
    margin: 60px auto;
    background: white;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    text-align: center;
    border-top: 5px solid var(--primary-color, #0ea5e9);
}
.payment-icon {
    font-size: 4rem;
    color: #f59e0b;
    margin-bottom: 20px;
}
.payment-amount {
    font-size: 2.5rem;
    font-weight: 800;
    color: #111827;
    margin: 20px 0;
}
.bank-details {
    background: #f8fafc;
    padding: 20px;
    border-radius: 10px;
    text-align: left;
    margin-bottom: 30px;
    border: 1px solid #e2e8f0;
}
.bank-details div {
    margin-bottom: 10px;
    font-size: 1.1rem;
    color: #475569;
}
.bank-details strong {
    color: #1e293b;
    display: inline-block;
    width: 140px;
}
.btn-whatsapp {
    background: #25D366;
    color: white;
    padding: 15px 30px;
    font-size: 1.2rem;
    font-weight: bold;
    border-radius: 30px;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s ease;
    width: 100%;
}
.btn-whatsapp:hover {
    background: #20bd5a;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(37, 211, 102, 0.3);
}
</style>

<div class="container">
    <div class="payment-container glass">
        <i class="fas fa-file-invoice-dollar payment-icon"></i>
        <h2>Activate Your Business Profile</h2>
        <p style="color: #64748b; font-size: 1.1rem; margin-top: 10px;">
            You have selected the <strong><?php echo htmlspecialchars($package_name); ?></strong> Package. 
            To activate your account and start posting ads, please deposit the following amount:
        </p>
        
        <div class="payment-amount">
            LKR <?php echo number_format($price, 2); ?>
        </div>
        
        <div class="bank-details">
            <div><strong>Bank:</strong> <?php echo $bank_name; ?></div>
            <div><strong>Account Name:</strong> <?php echo $account_name; ?></div>
            <div><strong>Account No:</strong> <?php echo $account_number; ?></div>
            <div><strong>Branch:</strong> <?php echo $branch; ?></div>
        </div>
        
        <p style="color: #64748b; margin-bottom: 20px;">
            After making the deposit, click the button below to send us your payment slip via WhatsApp. We will verify and activate your account immediately.
        </p>
        
        <a href="<?php echo $whatsapp_link; ?>" target="_blank" class="btn-whatsapp">
            <i class="fab fa-whatsapp" style="margin-right: 10px; font-size: 1.4rem;"></i> Send Payment Slip
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
