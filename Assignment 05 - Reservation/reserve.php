<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit();
}

// Get form data
$customer_name = htmlspecialchars($_POST['customer_name']);
$check_in = new DateTime($_POST['check_in']);
$check_out = new DateTime($_POST['check_out']);
$hotel = $_POST['hotel'];
$room_type = $_POST['room_type'];

// Calculate number of days
$interval = $check_in->diff($check_out);
$days = $interval->days;
if ($days < 1) $days = 1; // Minimum 1 day

// 1. Hotel and Room Pricing Matrix
$hotel_prices = [
    'Riverside hotel' => [
        'Standard Double' => 7500,
        'Deluxe Twin Room' => 8500,
        'Executive Suite' => 10000
    ],
    'Lagoon view hotel' => [
        'Standard Double' => 8500,
        'Deluxe Twin Room' => 10000,
        'Executive Suite' => 12500
    ],
    'Nature Villa' => [
        'Standard Double' => 10000,
        'Deluxe Twin Room' => 12500,
        'Executive Suite' => 15000
    ],
    'Beach Resort' => [
        'Standard Double' => 12500,
        'Deluxe Twin Room' => 15000,
        'Executive Suite' => 20000
    ]
];

$room_rate = $hotel_prices[$hotel][$room_type];
$room_total = $room_rate * $days;

// 2. Board Charges
$board_type = $_POST['board_type'];
$board_charge = 0;
if ($board_type === 'Full board') {
    $board_charge = 3500;
}

// 3. Activities Calculation
$activity_prices = [
    'spa' => 5000,
    'cycling' => 400,
    'swimming' => 1000,
    'gym' => 850
];

$selected_activities = [];
$activities_total = 0;

foreach ($activity_prices as $key => $price) {
    // Check if checkbox is ticked and hours are provided
    if (isset($_POST[$key . '_check']) && isset($_POST[$key . '_hours']) && $_POST[$key . '_hours'] > 0) {
        $hours = (int)$_POST[$key . '_hours'];
        $cost = $hours * $price;
        $activities_total += $cost;
        $selected_activities[] = [
            'name' => ucfirst($key) . " (" . $hours . "h)",
            'cost' => $cost
        ];
    }
}

// Grand Total
$grand_total = $room_total + $board_charge + $activities_total;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reservation Receipt</title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; margin: 40px; }
        .receipt-box {
            border: 2px solid #000;
            padding: 20px 30px;
            width: 550px;
            margin: 0 auto;
        }
        .header { text-align: center; font-weight: bold; font-size: 20px; margin-bottom: 20px; }
        .customer-name { font-weight: bold; font-size: 16px; margin-bottom: 20px; }
        
        .details-table { width: 100%; border-collapse: collapse; font-size: 15px; }
        .details-table td { padding: 3px 0; vertical-align: top; }
        
        .charges-header { text-align: right; font-weight: bold; padding-bottom: 5px; }
        
        .right-align { text-align: right; }
        .bold { font-weight: bold; }
        
        .activities-title { font-weight: bold; margin-top: 10px; margin-bottom: 5px; font-size: 15px;}
        .activity-item { font-size: 14px; margin-left: 5px; }
        .activity-cost { float: right; }
        
        .total-row { border-top: 1px solid #000; margin-top: 15px; padding-top: 10px; font-weight: bold; font-size: 16px;}
    </style>
</head>
<body>

    <div class="receipt-box">
        <div class="header">Reservation Receipt</div>
        
        <div class="customer-name">Customer Name : <?php echo $customer_name; ?></div>
        
        <table class="details-table">
            <tr>
                <td width="40%"></td>
                <td width="30%"></td>
                <td width="30%" class="charges-header">Charges (Rs.)</td>
            </tr>
            <tr>
                <td>Hotel:</td>
                <td><?php echo $hotel; ?></td>
                <td></td>
            </tr>
            <tr>
                <td>Room type:</td>
                <td><?php echo $room_type; ?></td>
                <td></td>
            </tr>
            <tr>
                <td>Number of days you stay:</td>
                <td><?php echo $days; ?></td>
                <td class="right-align"><?php echo number_format($room_total, 2); ?></td>
            </tr>
            <tr>
                <td>Full board/ half board:</td>
                <td><?php echo $board_type; ?></td>
                <td class="right-align"><?php echo number_format($board_charge, 2); ?></td>
            </tr>
        </table>

        <?php if (count($selected_activities) > 0): ?>
            <div class="activities-title">Activities</div>
            <?php foreach ($selected_activities as $activity): ?>
                <div class="activity-item">
                    <?php echo $activity['name']; ?>
                    <span class="activity-cost"><?php echo number_format($activity['cost'], 2); ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="total-row">
            <table width="100%">
                <tr>
                    <td width="60%"></td>
                    <td width="15%">Total</td>
                    <td width="25%" class="right-align"><?php echo number_format($grand_total, 2); ?></td>
                </tr>
            </table>
        </div>

    </div>

    <div style="text-align: center; margin-top: 20px;">
        <a href="index.php">Make Another Reservation</a>
    </div>

</body>
</html>