<?php
require_once 'functions.php';

$pageMessage = "";

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['unsubscribe_email'])) {
    $userEmail = urldecode($_GET['unsubscribe_email']);

    if (filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
        $confirmationCode = generateVerificationCode();

        file_put_contents(__DIR__ . "/unsubscribe_codes.txt", "$userEmail:$confirmationCode\n", FILE_APPEND);

        $emailSubject = "Confirm Your Unsubscription";
        $emailBody = "<p>To confirm your unsubscription, use this code: <strong>" . htmlspecialchars($confirmationCode) . "</strong></p>";
        $emailHeaders = "MIME-Version: 1.0\r\n";
        $emailHeaders .= "Content-type: text/html; charset=UTF-8\r\n";
        $emailHeaders .= "From: no-reply@example.com\r\n";

        mail($userEmail, $emailSubject, $emailBody, $emailHeaders);
        $pageMessage = "A verification code has been dispatched to your email address.";
    } else {
        $pageMessage = "The provided email format is invalid.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedEmail = $_POST['unsubscribe_email'] ?? '';
    $submittedCode = $_POST['unsubscribe_verification_code'] ?? '';

    if (!empty($submittedEmail) && empty($submittedCode)) {
        $confirmationCode = generateVerificationCode();
        file_put_contents(__DIR__ . "/unsubscribe_codes.txt", "$submittedEmail:$confirmationCode\n", FILE_APPEND);

        $emailSubject = "Confirm Unsubscription";
        $emailBody = "<p>To confirm your unsubscription, use this code: <strong>" . htmlspecialchars($confirmationCode) . "</strong></p>";
        $emailHeaders = "MIME-Version: 1.0\r\n";
        $emailHeaders .= "Content-type: text/html; charset=UTF-8\r\n";
        $emailHeaders .= "From: no-reply@example.com\r\n";

        mail($submittedEmail, $emailSubject, $emailBody, $emailHeaders);
        $pageMessage = "Verification code sent to your email.";
    } elseif (!empty($submittedEmail) && !empty($submittedCode)) {
        $storedCodesContent = @file_get_contents(__DIR__ . "/unsubscribe_codes.txt");
        $codeLines = explode("\n", $storedCodesContent);
        $isCodeMatched = false;

        foreach ($codeLines as $singleLine) {
            if (trim($singleLine) === "{$submittedEmail}:{$submittedCode}") {
                $registeredEmailsFile = __DIR__ . '/registered_emails.txt';
                $currentRegisteredEmails = file($registeredEmailsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

                
                $submittedEmailNormalized = strtolower(trim($submittedEmail));

                $updatedEmailList = array_filter($currentRegisteredEmails, function ($existingEmail) use ($submittedEmailNormalized) {
                    return strtolower(trim($existingEmail)) !== $submittedEmailNormalized;
                });


                
                file_put_contents($registeredEmailsFile, implode(PHP_EOL, $updatedEmailList) . PHP_EOL);
                $pageMessage = "You have been successfully unsubscribed.";
                $isCodeMatched = true;
                break;
            }
        }

        if (!$isCodeMatched) {
            $pageMessage = "The verification code entered is incorrect or has expired.";
        }
    } else {
        $pageMessage = "Please provide both your email and the verification code.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Unsubscribe from Updates</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #eef1f5;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            box-sizing: border-box;
        }

        h2 {
            color: #2c3e50;
            margin-bottom: 25px;
            font-size: 2em;
        }

        form {
            background: #ffffff;
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            width: 100%;
            max-width: 380px;
            margin-bottom: 25px;
            box-sizing: border-box;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: bold;
            font-size: 0.95em;
        }

        input[type="email"], input[type="text"] {
            width: calc(100% - 20px);
            padding: 12px 10px;
            margin-bottom: 25px;
            border: 1px solid #dcdcdc;
            border-radius: 8px;
            font-size: 1em;
            box-sizing: border-box;
            transition: border-color 0.3s ease;
        }

        input[type="email"]:focus, input[type="text"]:focus {
            border-color: #3498db;
            outline: none;
        }

        button {
            width: 100%;
            padding: 12px;
            background-color: #e74c3c;
            border: none;
            color: white;
            border-radius: 8px;
            font-size: 1.05em;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        button:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
        }

        .message {
            width: 100%;
            max-width: 380px;
            text-align: center;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.95em;
            box-sizing: border-box;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>

<h2>Manage Your Subscription</h2>

<?php if (!empty($pageMessage)): ?>
    <div class="message <?= strpos($pageMessage, 'successfully') !== false ? 'success' : 'error' ?>">
        <?= htmlspecialchars($pageMessage) ?>
    </div>
<?php endif; ?>

<form method="POST">
    <label for="unsubscribe_email">Your Email Address:</label>
    <input type="email" id="unsubscribe_email" name="unsubscribe_email" required
           value="<?= htmlspecialchars($_GET['unsubscribe_email'] ?? '') ?>">

    <label for="unsubscribe_verification_code">Enter Verification Code:</label>
    <input type="text" id="unsubscribe_verification_code" name="unsubscribe_verification_code" maxlength="6" required>

    <button id="verify-unsubscribe" type="submit">Verify</button>
</form>

<!-- Separate form for initial unsubscribe request -->
<form method="POST">
    <label for="submit-unsubscribe-email">Your Email Address:</label>
    <input type="email" id="submit-unsubscribe-email" name="unsubscribe_email" required>
    <button id="submit-unsubscribe" type="submit">Unsubscribe</button>
</form>

</body>
</html>
