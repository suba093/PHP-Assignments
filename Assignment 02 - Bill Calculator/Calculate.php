<?php
$prices = [
    'biscuits' => 50,
    'noodles'  => 100,
    'bread'    => 40,
    'milk'     => 60,
    'eggs'     => 5,
    'dhal'     => 75,
];

$labels = [
    'biscuits' => 'Biscuits',
    'noodles'  => 'Noodles',
    'bread'    => 'Bread',
    'milk'     => 'Milk',
    'eggs'     => 'Eggs',
    'dhal'     => 'Dhal',
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

$quantities = [];
$errors = [];
$total = 0;

foreach ($prices as $item => $price) {
    $value = $_POST[$item] ?? null;
    $pattern = $item === 'dhal' ? '/^\d+(?:\.\d{1,2})?$/' : '/^\d+$/';

    if (!is_string($value) || !preg_match($pattern, $value)) {
        $errors[] = $labels[$item] . ' quantity must be a non-negative '
            . ($item === 'dhal' ? 'number with up to 2 decimal places.' : 'whole number.');
        continue;
    }

    $quantities[$item] = (float)$value;
    $total += $price * $quantities[$item];
}

function formatMoney($amount) {
    return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Your Total Bill</title>
</head>
<body>
  <h1>Your Total Bill</h1>

  <?php if ($errors): ?>
    <p>Please correct the following:</p>
    <ul>
      <?php foreach ($errors as $error): ?>
        <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p>Total Bill: Rs<?= formatMoney($total) ?></p>
  <?php endif; ?>

  <a href="index.html">Go Back</a>
</body>
</html>
