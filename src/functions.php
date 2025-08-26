<?php

/**
 * Generate a 6-digit numeric verification code.
 */
function generateVerificationCode(): string {
  return (string) mt_rand(100000, 999999);
    // TODO: Implement this function
}

/**
 * Send a verification code to an email.
 */
function sendVerificationEmail(string $email, string $code): bool {
  
  $mailSubject = "Your Verification Code";
  $mailBody = "<p>Your verification code is: <strong>$code</strong></p>";
    
  $mailHeaders = "MIME-Version: 1.0\r\n";
  $mailHeaders .= "Content-type: text/html; charset=UTF-8\r\n";
  $mailHeaders .= "From: no-reply@example.com\r\n";

  file_put_contents(__DIR__ . "/mail_debug.log.txt", "Attempting to send to $email with code $code\n", FILE_APPEND);

  $dispatchResult = mail($email, $mailSubject, $mailBody, $mailHeaders);
  file_put_contents(__DIR__ . "/mail_debug.log.txt", "Mail dispatch result: " . ($dispatchResult ? "Success" : "Failure") . "\n", FILE_APPEND);
    
  return $dispatchResult;

    // return mail($email, $subject, $message, $headers);
    // TODO: Implement this function
}

/**
 * Register an email by storing it in a file.
 */
function registerEmail(string $email): bool {
  $file = __DIR__ . '/registered_emails.txt';
    
  $existingEmails = file_exists($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];

  if (!in_array($email, $existingEmails)) {
      file_put_contents($file, $email . PHP_EOL, FILE_APPEND);
      return true;
  }
  return false;
    // TODO: Implement this function
}

/**
 * Unsubscribe an email by removing it from the list.
 */
function unsubscribeEmail(string $email): bool {
    $file = __DIR__ . '/registered_emails.txt';

    if (!file_exists($file)) {
        return false;
    }

    $email = trim(strtolower($email));  
    $currentEmails = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    
    $normalizedEmails = array_map('strtolower', array_map('trim', $currentEmails));

    if (!in_array($email, $normalizedEmails)) {
        return false;
    }

    $code = generateVerificationCode();
    file_put_contents(__DIR__ . "/unsubscribe_codes.txt", "$email:$code\n", FILE_APPEND);

    $subject = "Confirm Unsubscription";
    $message = "<p>To confirm unsubscription, use this code: <strong>$code</strong></p>";
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: no-reply@example.com\r\n";

    return mail($email, $subject, $message, $headers);
}

/**
 * Fetch GitHub timeline.
 */
function fetchGitHubTimeline() {
  $requestContext = stream_context_create([
      'http' => ['header' => "User-Agent: PHP-Script"] 
  ]);
  
  $jsonData = @file_get_contents("https://api.github.com/events", false, $requestContext);
  
  return $jsonData ? json_decode($jsonData, true) : [];
    // TODO: Implement this function
}

/**
 * Format GitHub timeline data. Returns a valid HTML sting.
 */
function formatGitHubData(array $data): string {
  $htmlOutput = "<h2>Recent GitHub Activity</h2><ul>"; 
  
  foreach (array_slice($data, 0, 5) as $gitEvent) {
      $eventType = htmlspecialchars($gitEvent['type'] ?? 'Undefined Event'); 
      $actorLogin = htmlspecialchars($gitEvent['actor']['login'] ?? 'Unknown User'); 
      $htmlOutput .= "<li>" . $eventType . " performed by " . $actorLogin . "</li>"; 
  }
  return $htmlOutput . "</ul>";
    // TODO: Implement this function
}

/**
 * Send the formatted GitHub updates to registered emails.
 */
function sendGitHubUpdatesToSubscribers(): void {
  $file = __DIR__ . '/registered_emails.txt';

  if (!file_exists($file)) {
      return;
  }

  $subscriberEmails = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

  $gitTimelineData = fetchGitHubTimeline();

  if (empty($gitTimelineData)) {
      return;
  }

  $emailHtmlContent = "<h2>GitHub Timeline Updates</h2>"; 
  $emailHtmlContent .= "<table border=\"1\">";
  $emailHtmlContent .= "<tr><th>Event</th><th>User</th></tr>";

  foreach (array_slice($gitTimelineData, 0, 5) as $eventDetail) {
      $activityType = htmlspecialchars($eventDetail['type'] ?? 'Unknown');
      $participatingUser = htmlspecialchars($eventDetail['actor']['login'] ?? 'Unknown');
      $emailHtmlContent .= "<tr><td>{$activityType}</td><td>{$participatingUser}</td></tr>";
  }

  $emailHtmlContent .= "</table>";

  $dispatchSubject = "Latest GitHub Updates";
  $dispatchHeaders = "MIME-Version: 1.0\r\n";
  $dispatchHeaders .= "Content-type: text/html; charset=UTF-8\r\n";
  $dispatchHeaders .= "From: no-reply@example.com\r\n";

  foreach ($subscriberEmails as $recipientEmail) {
      $trimmedRecipient = trim($recipientEmail);
      if (empty($trimmedRecipient)) continue;

      $encodedEmail = urlencode($trimmedRecipient);
      $unsubscribeLink = "http://localhost:8000/unsubscribe.php?unsubscribe_email={$encodedEmail}";

      $finalBody = $emailHtmlContent;
      $finalBody .= "<p><a href=\"{$unsubscribeLink}\" id=\"unsubscribe-button\">Unsubscribe</a></p>";

      mail($trimmedRecipient, $dispatchSubject, $finalBody, $dispatchHeaders);
  }
    // TODO: Implement this function
}
