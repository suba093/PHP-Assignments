<?php
$itemRows = [0, 1, 2];
$shopFields = [
    'shop_name' => 'Shop Name',
    'address' => 'Address',
    'contact' => 'Contact Number',
    'email' => 'Email Address',
];

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($cents) {
    return number_format($cents / 100, 2, '.', ',');
}

function formValue($row, $key) {
    return isset($row[$key]) && is_string($row[$key]) ? $row[$key] : '';
}

$isSubmitted = $_SERVER['REQUEST_METHOD'] === 'POST';
$shop = [];
foreach ($shopFields as $key => $label) {
    $value = $_POST[$key] ?? '';
    $shop[$key] = is_string($value) ? trim($value) : '';
}

$itemsInput = $_POST['items'] ?? [];
$errors = [];
$invoiceItems = [];
$grossTotal = 0;
$totalDiscount = 0;

if ($isSubmitted) {
    foreach ($shopFields as $key => $label) {
        if ($shop[$key] === '') {
            $errors[] = $label . ' is required.';
        }
    }

    if ($shop['email'] !== '' && !filter_var($shop['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (!is_array($itemsInput)) {
        $itemsInput = [];
        $errors[] = 'Enter valid item details.';
    }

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

        // The sample invoice applies 2% at quantity 10 and 10% above 20.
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
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $isSubmitted && !$errors ? 'Shop Invoice' : 'Invoice Details' ?></title>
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
    .shop-fields {
      display: grid;
      grid-template-columns: 170px minmax(0, 1fr);
      gap: 12px;
      max-width: 600px;
    }
    .shop-fields label { align-self: center; }
    input {
      width: 100%;
      min-width: 0;
      padding: 9px;
      border: 1px solid #cbd5e1;
      border-radius: 3px;
      font: inherit;
    }
    .items-form { margin-top: 40px; }
    .item-row {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 10px;
      margin: 10px 0;
    }
    .column-headings {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 10px;
      margin-bottom: 10px;
      text-align: center;
      font-weight: bold;
    }
    .buttons { display: flex; gap: 12px; margin-top: 20px; }
    button {
      padding: 9px 18px;
      border: 1px solid #cbd5e1;
      border-radius: 4px;
      background: #f8fafc;
      font: inherit;
      cursor: pointer;
    }
    button[type="submit"] { background: #e8f0fe; }
    .errors {
      margin-bottom: 20px;
      padding: 12px 16px;
      border: 1px solid #fca5a5;
      background: #fef2f2;
      color: #991b1b;
    }
    .invoice-contact { line-height: 1.6; }
    table { width: 100%; margin-top: 24px; border-collapse: collapse; }
    th, td { padding: 12px 8px; text-align: center; }
    .invoice { border: 1px solid #9ca3af; }
    .invoice th { font-weight: normal; }
    .summary td { padding-top: 8px; padding-bottom: 8px; }
    .summary-label { text-align: right; font-weight: bold; }
    .summary-value { font-weight: bold; }
    @media (max-width: 650px) {
      main { padding: 18px; }
      .shop-fields { grid-template-columns: 1fr; gap: 6px; }
      .items-form { overflow-x: auto; }
      .item-row, .column-headings { min-width: 620px; }
      .invoice { font-size: 14px; }
      th, td { padding: 8px 4px; }
    }
  </style>
</head>
<body>
<main>
<?php if ($isSubmitted && !$errors): ?>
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
  <p><a href="index.php">Go Back</a></p>
<?php else: ?>
  <h1>Shop Invoice Details</h1>

  <?php if ($errors): ?>
    <div class="errors" role="alert">
      <strong>Please correct the following:</strong>
      <ul>
        <?php foreach ($errors as $error): ?>
          <li><?= h($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="index.php">
    <div class="shop-fields">
      <label for="shop_name">Shop Name:</label>
      <input id="shop_name" name="shop_name" value="<?= h($shop['shop_name']) ?>" required>
      <label for="address">Address:</label>
      <input id="address" name="address" value="<?= h($shop['address']) ?>" required>
      <label for="contact">Contact Number:</label>
      <input id="contact" name="contact" type="tel" value="<?= h($shop['contact']) ?>" required>
      <label for="email">Email Address:</label>
      <input id="email" name="email" type="email" value="<?= h($shop['email']) ?>" required>
    </div>

    <div class="items-form">
      <div class="column-headings">
        <span>Item Code</span>
        <span>Item Name</span>
        <span>Quantity</span>
        <span>Unit Price (Rs.)</span>
      </div>

      <?php foreach ($itemRows as $index): ?>
        <?php $row = isset($itemsInput[$index]) && is_array($itemsInput[$index]) ? $itemsInput[$index] : []; ?>
        <div class="item-row">
          <input name="items[<?= $index ?>][code]" aria-label="Item <?= $index + 1 ?> code"
                 value="<?= h(formValue($row, 'code')) ?>" placeholder="Item code">
          <input name="items[<?= $index ?>][name]" aria-label="Item <?= $index + 1 ?> name"
                 value="<?= h(formValue($row, 'name')) ?>" placeholder="Item name">
          <input name="items[<?= $index ?>][quantity]" type="number" min="1" max="1000000" step="1"
                 aria-label="Item <?= $index + 1 ?> quantity"
                 value="<?= h(formValue($row, 'quantity')) ?>" placeholder="Quantity">
          <input name="items[<?= $index ?>][unit_price]" type="number" min="0" max="1000000" step="0.01"
                 aria-label="Item <?= $index + 1 ?> unit price"
                 value="<?= h(formValue($row, 'unit_price')) ?>" placeholder="Unit price">
        </div>
      <?php endforeach; ?>
    </div>

    <div class="buttons">
      <button type="submit">Submit</button>
      <button type="button" id="clear-form">Clear</button>
    </div>
  </form>
  <script>
    document.getElementById('clear-form').addEventListener('click', function () {
      const form = this.form;
      form.reset();
      form.querySelectorAll('input').forEach(function (input) {
        input.value = '';
      });
    });
  </script>
<?php endif; ?>
</main>
</body>
</html>
