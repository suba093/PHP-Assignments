<?php
$shopFields = [
    'shop_name' => 'Shop Name',
    'address' => 'Address',
    'contact' => 'Contact Number',
    'email' => 'Email Address',
];
$itemRows = [0, 1, 2];

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($cents) {
    return number_format($cents / 100, 2, '.', ',');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

$shop = [];
$errors = [];
foreach ($shopFields as $key => $label) {
    $value = $_POST[$key] ?? '';
    $shop[$key] = is_string($value) ? trim($value) : '';
    if ($shop[$key] === '') {
        $errors[] = $label . ' is required.';
    }
}

if ($shop['email'] !== '' && !filter_var($shop['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Enter a valid email address.';
}

$itemsInput = $_POST['items'] ?? [];
if (!is_array($itemsInput)) {
    $itemsInput = [];
    $errors[] = 'Enter valid item details.';
}

$invoiceItems = [];
$grossTotal = 0;
$totalDiscount = 0;

foreach ($itemRows as $index) {
    $row = $itemsInput[$index] ?? [];
    if (!is_array($row)) {
        $row = [];
    }

    $code = isset($row['code']) && is_string($row['code']) ? trim($row['code']) : '';
    $name = isset($row['name']) && is_string($row['name']) ? trim($row['name']) : '';
    $quantity = isset($row['quantity']) && is_string($row['quantity']) ? trim($row['quantity']) : '';
    $unitPrice = isset($row['unit_price']) && is_string($row['unit_price']) ? trim($row['unit_price']) : '';

    if ($code === '' && $name === '' && $quantity === '' && $unitPrice === '') {
        continue;
    }

    if ($code === '' || $name === '' || $quantity === '' || $unitPrice === '') {
        $errors[] = 'Complete all fields for item row ' . ($index + 1) . '.';
        continue;
    }

    if (!preg_match('/^\d+$/', $quantity) || (int)$quantity < 1 || (int)$quantity > 1000000) {
        $errors[] = 'Quantity for item row ' . ($index + 1) . ' must be a whole number from 1 to 1,000,000.';
        continue;
    }

    if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $unitPrice) || (float)$unitPrice > 1000000) {
        $errors[] = 'Unit price for item row ' . ($index + 1) . ' must be a non-negative amount with up to 2 decimal places.';
        continue;
    }

    $quantity = (int)$quantity;
    $unitPriceCents = (int)round((float)$unitPrice * 100);
    $gross = $quantity * $unitPriceCents;
    $freeQuantity = $quantity > 50 ? intdiv($quantity, 30) * 5 : 0;
    $payableQuantity = $quantity - $freeQuantity;

    if ($quantity > 20) {
        $discountRate = 10;
    } elseif ($quantity >= 10) {
        $discountRate = 2;
    } else {
        $discountRate = 0;
    }

    $payableBeforeDiscount = $payableQuantity * $unitPriceCents;
    $lineTotal = $payableBeforeDiscount - (int)round($payableBeforeDiscount * $discountRate / 100);
    $lineDiscount = $gross - $lineTotal;

    $invoiceItems[] = [
        'code' => $code,
        'name' => $name,
        'quantity' => $quantity,
        'free_quantity' => $freeQuantity,
        'gross' => $gross,
    ];
    $grossTotal += $gross;
    $totalDiscount += $lineDiscount;
}

if (!$invoiceItems) {
    $errors[] = 'Enter at least one item.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shop Invoice</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 24px;
      background: #f3f4f6;
      color: #222;
      font: 16px Arial, sans-serif;
    }
    main {
      width: min(1050px, 100%);
      margin: 20px auto;
      padding: 28px;
      background: #fff;
      border: 1px solid #d1d5db;
    }
    h1 { margin: 0 0 24px; text-align: center; }
    .invoice-contact { line-height: 1.6; }
    table { width: 100%; margin-top: 24px; border-collapse: collapse; }
    th, td { padding: 12px 8px; text-align: center; }
    .invoice { border: 1px solid #9ca3af; }
    .invoice th { font-weight: normal; }
    .summary td { padding-top: 8px; padding-bottom: 8px; }
    .summary-label { text-align: right; font-weight: bold; }
    .summary-value { font-weight: bold; }
    .errors {
      margin-bottom: 20px;
      padding: 12px 16px;
      border: 1px solid #fca5a5;
      background: #fef2f2;
      color: #991b1b;
    }
    @media (max-width: 650px) {
      main { padding: 18px; }
      .invoice { font-size: 14px; }
      th, td { padding: 8px 4px; }
    }
  </style>
</head>
<body>
<main>
<?php if ($errors): ?>
  <h1>Please correct these errors</h1>
  <div class="errors" role="alert">
    <ul>
      <?php foreach ($errors as $error): ?>
        <li><?= h($error) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <p><a href="index.html">Go Back to Form</a></p>
<?php else: ?>
  <h1><?= h($shop['shop_name']) ?> - Invoice</h1>
  <div class="invoice-contact">
    Address: <?= nl2br(h($shop['address'])) ?><br>
    Contact Number: <?= h($shop['contact']) ?><br>
    Email: <?= h($shop['email']) ?>
  </div>

  <table class="invoice">
    <thead>
      <tr>
        <th>Item Code</th>
        <th>Item Name</th>
        <th>Quantity</th>
        <th>Price (Rs.)</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($invoiceItems as $item): ?>
        <tr>
          <td><?= h($item['code']) ?></td>
          <td><?= h($item['name']) ?></td>
          <td>
            <?= number_format($item['quantity']) ?>
            <?php if ($item['free_quantity'] > 0): ?>
              (<?= number_format($item['free_quantity']) ?> free)
            <?php endif; ?>
          </td>
          <td><?= money($item['gross']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <table class="summary">
    <tr>
      <td class="summary-label">Discount</td>
      <td class="summary-value"><?= money($totalDiscount) ?></td>
    </tr>
    <tr>
      <td class="summary-label">Total</td>
      <td class="summary-value"><?= money($grossTotal - $totalDiscount) ?></td>
    </tr>
  </table>
  <p><a href="index.html">Go Back</a></p>
<?php endif; ?>
</main>
</body>
</html>
