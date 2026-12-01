<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit();
}

// Get form data
$full_name = htmlspecialchars($_POST['full_name']);
$age = htmlspecialchars($_POST['age']);
$address = htmlspecialchars($_POST['address']);
$contact = htmlspecialchars($_POST['contact']);
$weight_kg = (float)$_POST['weight_kg'];
$height_cm = (float)$_POST['height_cm'];

// 1. Conversions based on the hints provided
// 1 Kg = 2.205 Pounds
$weight_pounds = $weight_kg * 2.205;

// 1 inch = 2.54 cm
$total_inches = $height_cm / 2.54;

// 1 foot = 12 inches
$feet = floor($total_inches / 12);
$inches = round($total_inches - ($feet * 12));

// Format height as requested (e.g., 5' 0")
$height_formatted = $feet . "' " . $inches . '"';

// 2. Calculate BMI
// Formula: (Weight in Pounds / (Height in inches)^2) * 703
$bmi_raw = ($weight_pounds / ($total_inches * $total_inches)) * 703;
$bmi = round($bmi_raw);

// 3. Determine BMI Category
$category = "";
if ($bmi < 18.5) {
    $category = "Under Healthy weight";
} elseif ($bmi >= 18.5 && $bmi <= 24.9) {
    $category = "Healthy Weight";
} elseif ($bmi >= 25 && $bmi <= 29.9) {
    $category = "Overweight";
} elseif ($bmi >= 30 && $bmi <= 34.9) {
    $category = "Obese I";
} elseif ($bmi >= 35 && $bmi <= 39.9) {
    $category = "Obese II";
} else {
    $category = "Obese III";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>BMI Report</title>
    <style>
        body { font-family: sans-serif; margin: 30px; }
        table { width: 100%; max-width: 600px; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; font-size: 16px; }
        .header-row td { border: none; padding: 5px 0; }
        .header-title { font-weight: bold; font-size: 18px; margin-bottom: 10px; }
        .no-border { border: none; }
        .center-text { text-align: center; }
    </style>
</head>
<body>

    <table>
        <!-- Title and Details -->
        <tr class="header-row">
            <td colspan="3" class="header-title">BMI Report of <?php echo $full_name; ?></td>
        </tr>
        <tr class="header-row"><td colspan="3">Age: <?php echo $age; ?></td></tr>
        <tr class="header-row"><td colspan="3">Address: <?php echo $address; ?></td></tr>
        <tr class="header-row"><td colspan="3" style="padding-bottom: 20px;">Contact Number: <?php echo $contact; ?></td></tr>

        <!-- Table Headers -->
        <tr>
            <th>Weight (Pounds)</th>
            <th>Height (Inches)</th>
            <th>BMI</th>
        </tr>

        <!-- Data Row -->
        <tr>
            <td><?php echo round($weight_pounds); ?></td>
            <td><?php echo $height_formatted; ?></td>
            <td><?php echo $bmi; ?></td>
        </tr>

        <!-- Category Row -->
        <tr>
            <td class="no-border"></td>
            <td class="center-text"><strong>Category</strong></td>
            <td><?php echo $category; ?></td>
        </tr>
    </table>

    <br>
    <a href="index.php">Calculate Another BMI</a>

</body>
</html>