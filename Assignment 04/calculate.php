<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit();
}

// Get form data
$client_name = htmlspecialchars($_POST['client_name']);
$account_number = htmlspecialchars($_POST['account_number']);
$type = $_POST['type'];
$package = $_POST['package'];
$extra_gb = (int)$_POST['extra_gb'];

// 1. Calculate Monthly Rental based on Package
$package_rentals = [
    'Basic' => 760,
    'Web Lite' => 1520,
    'Any Blast' => 2340,
    'Family Plan' => 3790
];
$monthly_rental = $package_rentals[$package];

// 2. Calculate Extra GB Charges (Tiered calculation)
$extra_charges = 0;
$remaining_gb = $extra_gb;

// Tier 1: 1 GB to 4 GB (Max 4 GB) @ Rs. 100
if ($remaining_gb > 0) {
    $tier1 = min($remaining_gb, 4);
    $extra_charges += $tier1 * 100;
    $remaining_gb -= $tier1;
}

// Tier 2: 5 GB to 19 GB (Max 15 GB) @ Rs. 85
if ($remaining_gb > 0) {
    $tier2 = min($remaining_gb, 15);
    $extra_charges += $tier2 * 85;
    $remaining_gb -= $tier2;
}

// Tier 3: 20 GB to 49 GB (Max 30 GB) @ Rs. 75
if ($remaining_gb > 0) {
    $tier3 = min($remaining_gb, 30);
    $extra_charges += $tier3 * 75;
    $remaining_gb -= $tier3;
}

// Tier 4: 50 GB upwards @ Rs. 60
if ($remaining_gb > 0) {
    $extra_charges += $remaining_gb * 60;
}

// 3. Calculate Fiber Rental (if applicable)
$fiber_rental = 0;
if ($type === 'Fiber') {
    $fiber_rental = 760;
}

// 4. Calculate Total
$total_bill = $fiber_rental + $monthly_rental + $extra_charges;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Internet Usage Summary</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; }
        h2 { font-size: 20px; margin-bottom: 5px; }
        p { margin: 5px 0; font-size: 16px; }
        table { width: 100%; max-width: 600px; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f9f9f9; }
        /* Remove borders for top text */
        .info-text { border: none; padding: 2px 0; font-size: 16px; }
    </style>
</head>
<body>

    <h2>Internet Usage Bill of Account Number <?php echo $account_number; ?></h2>
    <p>Customer Name : <?php echo $client_name; ?></p>
    <p>Internet Package : <?php echo $package; ?></p>

    <table>
        <thead>
            <tr>
                <th></th>
                <th>Units</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($type === 'Fiber'): ?>
            <tr>
                <td>Rental : Fiber</td>
                <td></td>
                <td>Rs. <?php echo number_format($fiber_rental); ?></td>
            </tr>
            <?php endif; ?>
            
            <tr>
                <td>Monthly Rental</td>
                <td></td>
                <td>Rs. <?php echo number_format($monthly_rental); ?></td>
            </tr>
            
            <tr>
                <td>Extra GB used</td>
                <td><?php echo $extra_gb; ?></td>
                <td>Rs. <?php echo number_format($extra_charges); ?></td>
            </tr>
            
            <tr>
                <td><strong>Total</strong></td>
                <td></td>
                <td><strong>Rs. <?php echo number_format($total_bill); ?></strong></td>
            </tr>
        </tbody>
    </table>

    <br>
    <a href="index.php">Calculate Another Bill</a>

</body>
</html>