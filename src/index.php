<?php
require_once 'functions.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle subscription form 
    if (isset($_POST['email']) && !isset($_POST['verification_code'])) {
        $email = $_POST['email'];
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $code = generateVerificationCode();
            file_put_contents(__DIR__ . "/code_cache.txt", "$email:$code\n", FILE_APPEND);
            sendVerificationEmail($email, $code);
            $message = " Verification code sent to your email.";
        } else {
            $message = " Invalid email format.";
        }
    }

    // Handle verification form
    if (isset($_POST['email'], $_POST['verification_code'])) {
        $verify_email = $_POST['email'];
        $verify_code = $_POST['verification_code'];
        $stored = @file_get_contents(__DIR__ . "/code_cache.txt");
        $lines = explode("\n", $stored);
        $matched = false;

        foreach ($lines as $line) {
            if (trim($line) === "$verify_email:$verify_code") {
                registerEmail($verify_email);
                $matched = true;
                $message = " Subscription successful.";
                break;
            }
        }

        if (!$matched) {
            $message = " Invalid verification code.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Email Verification</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f2f2f2;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 40px;
    }

    h2 {
      color: #333;
    }

    form {
      background: #fff;
      padding: 20px 25px;
      margin: 20px 0;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.08);
      width: 300px;
    }

    input[type="email"],
    input[type="text"] {
      width: 100%;
      padding: 10px;
      margin: 10px 0;
      font-size: 14px;
      border: 1px solid #ccc;
      border-radius: 6px;
      box-sizing: border-box;
      transition: border-color 0.3s;
    }

    input:focus {
      border-color: #5b9bd5;
      outline: none;
    }

    button {
      width: 100%;
      padding: 10px;
      font-size: 15px;
      background: #5b9bd5;
      color: white;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      transition: background 0.3s ease;
    }

    button:hover {
      background: #3a7bbf;
    }

    .message {
      background-color: #fff3cd;
      border: 1px solid #ffeeba;
      color: #856404;
      padding: 10px;
      border-radius: 6px;
      margin-bottom: 20px;
      width: 300px;
      text-align: center;
    }
  </style>
</head>
<body>

  <h2>Subscribe to GitHub Timeline</h2>

  <?php if (!empty($message)): ?>
    <div class="message"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <!-- Email Input & Submit -->
  <form method="POST">
    <input type="email" name="email" placeholder="Enter your email" required>
    <button id="submit-email" type="submit">Subscribe</button>
  </form>

  <!--  Verification Code Form -->
  <form method="POST">
    <input type="email" name="email" placeholder="Your email" required>
    <input type="text" name="verification_code" maxlength="6" placeholder="Verification code" required>
    <button id="submit-verification" type="submit">Verify</button>
  </form>

</body>
</html>
