<?php
include 'includes/header.php';
include 'includes/db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['ad_id'])) {
    header('Location: index.php');
    exit;
}

$ad_id = intval($_GET['ad_id']);
$user_id = $_SESSION['user_id'];

// Fetch ad details
$ad_query = $conn->query("SELECT title FROM ads WHERE id='$ad_id' AND user_id='$user_id'");
if ($ad_query->num_rows == 0) {
    header('Location: profile.php');
    exit;
}
$ad = $ad_query->fetch_assoc();

// Get personal ad price
$price = 0;
$pkg_query = $conn->query("SELECT price FROM subscription_packages WHERE type='personal' LIMIT 1");
if ($pkg_query && $pkg_query->num_rows > 0) {
    $price = $pkg_query->fetch_assoc()['price'];
}

// Payment Details Placeholders
$bank_name = "Commercial Bank of Ceylon";
$account_name = "Adabera Pvt Ltd";
$account_number = "1234567890";
$branch = "Colombo Main";

$ad_ref = "AD-" . str_pad($ad_id, 4, '0', STR_PAD_LEFT);

// WhatsApp Number Placeholder
$whatsapp_number = "94700000000"; // include country code without '+'
$whatsapp_msg = urlencode("Hello Adabera,\n\nI just posted a Personal Ad and made the payment.\nAd Reference: ".$ad_ref."\nAd Title: ".$ad['title']."\n\nHere is my payment slip:");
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
        <h2>Publish Your Ad</h2>
        <p style="color: #64748b; font-size: 1.1rem; margin-top: 10px;">
            Your ad <strong style="color:#0ea5e9;"><?php echo htmlspecialchars($ad['title']); ?></strong> has been saved!
        </p>
        <div style="background:#f1f5f9; padding:10px; border-radius:10px; margin:15px 0; font-weight:bold; color:#334155; font-size:1.2rem; display:inline-block; border:1px dashed #94a3b8;">
            Ad Reference: <span style="color:#ef4444;"><?php echo $ad_ref; ?></span>
        </div>
        <p style="color: #64748b; font-size: 1.1rem;">
            To activate this ad on our platform, please deposit the following amount:
        </p>
        
        <div class="payment-amount">
            LKR <?php echo number_format($price, 2); ?>
        </div>
        
        <div class="bank-details">
            <div><strong>Bank:</strong> <?php echo $bank_name; ?></div>
            <div><strong>Account Name:</strong> <?php echo $account_name; ?></div>
            <div><strong>Account No:</strong> <?php echo $account_number; ?></div>
            <div><strong>Branch:</strong> <?php echo $branch; ?></div>
            <div style="margin-top:20px; color:#b91c1c; font-weight:bold; text-align:center;">
                <i class="fas fa-exclamation-triangle"></i> IMPORTANT: You MUST mention <span style="text-decoration:underline;"><?php echo $ad_ref; ?></span> in your payment remarks so we can identify your payment.
            </div>
        </div>
        
        <p style="color: #64748b; margin-bottom: 20px;">
            After making the deposit, click the button below to automatically send us your payment slip via WhatsApp along with your Ad ID.
        </p>
        
        <a href="<?php echo $whatsapp_link; ?>" target="_blank" class="btn-whatsapp">
            <i class="fab fa-whatsapp" style="margin-right: 10px; font-size: 1.4rem;"></i> Send Payment Slip via WhatsApp
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
