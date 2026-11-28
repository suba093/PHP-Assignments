<?php
function clean($value) {
    return trim(htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8"));
}

function isValidDate($date) {
    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $date)) {
        return false;
    }

    [$year, $month, $day] = array_map("intval", explode("-", $date));
    return checkdate($month, $day, $year);
}

$errors = [];
$values = [
    "full_name" => clean($_POST["full_name"] ?? ""),
    "email" => clean($_POST["email"] ?? ""),
    "contact_number" => clean($_POST["contact_number"] ?? ""),
    "dob" => clean($_POST["dob"] ?? ""),
    "position" => clean($_POST["position"] ?? ""),
    "cover_letter" => clean($_POST["cover_letter"] ?? ""),
    "linkedin" => clean($_POST["linkedin"] ?? ""),
    "experience" => clean($_POST["experience"] ?? "")
];
$skills = $_POST["skills"] ?? [];
if (!is_array($skills)) {
    $skills = [];
}
$allowedSkills = ["HTML", "CSS", "JavaScript", "PHP", "Java"];
$skills = array_values(array_intersect($allowedSkills, array_map("strval", $skills)));

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.html");
    exit;
}

if ($values["full_name"] === "") {
    $errors["full_name"] = "Full name is required.";
}
if ($values["email"] === "") {
    $errors["email"] = "Email address is required.";
} elseif (!filter_var($values["email"], FILTER_VALIDATE_EMAIL)) {
    $errors["email"] = "Enter a valid email address.";
}
if ($values["contact_number"] === "") {
    $errors["contact_number"] = "Contact number is required.";
} elseif (!preg_match("/^0[0-9]{9}$/", $values["contact_number"])) {
    $errors["contact_number"] = "Contact number must contain 10 digits and start with 0.";
}
if ($values["dob"] === "") {
    $errors["dob"] = "Date of birth is required.";
} elseif (!isValidDate($values["dob"])) {
    $errors["dob"] = "Enter a valid date of birth.";
} elseif (strtotime($values["dob"]) >= strtotime("today")) {
    $errors["dob"] = "Date of birth must be before today.";
}
if ($values["position"] === "") {
    $errors["position"] = "Please select a position.";
} elseif (!in_array($values["position"], ["Software Developer", "Web Designer", "Project Manager"], true)) {
    $errors["position"] = "Please select a valid position.";
}
if ($values["cover_letter"] === "") {
    $errors["cover_letter"] = "Cover letter is required.";
}
if ($values["linkedin"] === "") {
    $errors["linkedin"] = "LinkedIn profile is required.";
} elseif (!filter_var($values["linkedin"], FILTER_VALIDATE_URL)) {
    $errors["linkedin"] = "Enter a valid LinkedIn profile URL.";
} elseif (!preg_match("/^https?:\/\/(?:www\.)?linkedin\.com\/[^\s]+$/i", $values["linkedin"])) {
    $errors["linkedin"] = "Enter a valid LinkedIn profile URL.";
}
if ($values["experience"] === "") {
    $errors["experience"] = "Work experience is required.";
} elseif (!ctype_digit($values["experience"]) || (int)$values["experience"] < 0) {
    $errors["experience"] = "Work experience must be zero or a positive whole number.";
}
if (empty($skills)) {
    $errors["skills"] = "Select at least one skill.";
}

$resume = $_FILES["resume"] ?? null;
if (!$resume || $resume["error"] === UPLOAD_ERR_NO_FILE) {
    $errors["resume"] = "Resume is required.";
} elseif ($resume["error"] !== UPLOAD_ERR_OK) {
    $errors["resume"] = "The resume could not be uploaded.";
} elseif (strtolower(pathinfo($resume["name"], PATHINFO_EXTENSION)) !== "pdf") {
    $errors["resume"] = "Resume must be a PDF file.";
} elseif ($resume["size"] <= 0) {
    $errors["resume"] = "Uploaded resume file is empty.";
} else {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $resume["tmp_name"]);
    finfo_close($finfo);
    if ($mimeType !== "application/pdf") {
        $errors["resume"] = "Resume must be a valid PDF file.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Application Result</title>
  <style>
    body {
      margin: 0;
      min-height: 100vh;
      display: grid;
      place-items: center;
      background: #f3f4f6;
      font-family: Arial, sans-serif;
    }
    .card {
      width: min(760px, calc(100% - 32px));
      padding: 32px;
      background: white;
      border-radius: 10px;
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
    }
    .success { color: #166534; }
    .error { color: #b91c1c; }
    ul { margin: 8px 0 20px; }
    a {
      display: inline-block;
      margin-top: 12px;
      color: #2670e8;
    }
  </style>
</head>
<body>
  <main class="card">
    <?php if (!empty($errors)): ?>
      <h1 class="error">Please correct the following errors</h1>
      <ul>
        <?php foreach ($errors as $error): ?>
          <li><?= $error ?></li>
        <?php endforeach; ?>
      </ul>
      <p>All fields marked with an error must be completed correctly.</p>
    <?php else: ?>
      <h1 class="success">Application Submitted Successfully</h1>
      <p><strong>Name:</strong> <?= $values["full_name"] ?></p>
      <p><strong>Email:</strong> <?= $values["email"] ?></p>
      <p><strong>Position:</strong> <?= $values["position"] ?></p>
      <p><strong>Skills:</strong> <?= htmlspecialchars(implode(", ", $skills)) ?></p>
    <?php endif; ?>
    <a href="index.html">Back to application form</a>
  </main>
</body>
</html>
