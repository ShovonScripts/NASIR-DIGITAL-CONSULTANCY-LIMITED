<?php
// send_email.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Get form data (matched to our new HTML form)
$name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS);
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_SPECIAL_CHARS);

// Validate required fields
if (empty($name) || empty($email) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'All required fields must be filled.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

try {
    $mail = new PHPMailer(true);

    // Server settings based on provided data
    $mail->isSMTP();
    $mail->Host = 'mail.ndc-agency.co.uk';
    $mail->SMTPAuth = true;
    $mail->Username = 'info@ndc-agency.co.uk';
    $mail->Password = '-';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL
    $mail->Port = 465; // SMTP Port 465

    $mail->SMTPDebug = 0;
    $mail->CharSet = 'UTF-8';

    // Recipients
    $mail->setFrom('info@ndc-agency.co.uk', 'NDC Agency Website');
    $mail->addAddress('info@ndc-agency.co.uk', 'NDC Agency Team');
    $mail->addReplyTo($email, $name);

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'New Contact Form Submission from ' . $name;

    // Email body
    $mail->Body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset=\"UTF-8\">
        <style>
            body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f4f4f4;}
            .container { max-width: 600px; margin: 40px auto; padding: 0; background-color: #ffffff; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden;}
            .header { background-color: #030305; padding: 40px 20px; text-align: center; border-bottom: 4px solid #f77f00;}
            .header h2 { margin: 0; color: #ffffff; font-weight: 600; font-size: 26px; letter-spacing: 1px;}
            .header p { margin: 8px 0 0 0; color: #a0a0b0; font-size: 13px; text-transform: uppercase; letter-spacing: 2px;}
            .content { padding: 40px 30px; }
            .field { margin-bottom: 25px; padding-bottom: 25px; border-bottom: 1px solid #f0f0f0; }
            .field:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
            .label { font-weight: bold; color: #7b2cbf; display: block; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; }
            .value { font-size: 16px; color: #111; }
            .message-box { margin-top: 12px; padding: 20px; background-color: #f8f9fa; border-left: 4px solid #7b2cbf; border-radius: 0 4px 4px 0; font-size: 15px; color: #444; line-height: 1.8;}
            .footer { padding: 25px; background-color: #fcfcfc; font-size: 12px; color: #888; text-align: center; border-top: 1px solid #eee; }
            .icon { vertical-align: middle; margin-right: 8px; width: 14px; height: 14px; opacity: 0.8; margin-bottom: 2px;}
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>NDC AGENCY</h2>
                <p>New Website Inquiry</p>
            </div>
            <div class='content'>
                <div class='field'>
                    <span class='label'><img src='https://img.icons8.com/ios-filled/50/7b2cbf/user.png' class='icon' alt='User'> Full Name</span>
                    <div class='value'>{$name}</div>
                </div>
                <div class='field'>
                    <span class='label'><img src='https://img.icons8.com/ios-filled/50/7b2cbf/new-post.png' class='icon' alt='Email'> Email Address</span>
                    <div class='value'><a href='mailto:{$email}' style='color: #7b2cbf; text-decoration: none;'>{$email}</a></div>
                </div>
                <div class='field'>
                    <span class='label'><img src='https://img.icons8.com/ios-filled/50/7b2cbf/quote-left.png' class='icon' alt='Message'> Message Content</span>
                    <div class='message-box'>
                        " . nl2br(htmlspecialchars($message)) . "
                    </div>
                </div>
                <div class='field'>
                    <span class='label'><img src='https://img.icons8.com/ios-filled/50/7b2cbf/clock.png' class='icon' alt='Clock'> Received On</span>
                    <div class='value' style='color: #666; font-size: 14px;'>" . date('F j, Y, h:i A') . "</div>
                </div>
            </div>
            <div class='footer'>
                <p>This message was automatically securely transmitted from the contact form on <strong>ndc-agency.co.uk</strong>.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    // Plain text version
    $mail->AltBody = "NEW CONTACT FORM SUBMISSION\n=======================\n\nName: {$name}\nEmail: {$email}\n\nMessage:\n{$message}\n\nSubmission Time: " . date('F j, Y, g:i a');

    // Send the email
    if ($mail->send()) {
        echo json_encode([
            'success' => true,
            'message' => 'Thank you! Your message has been sent successfully.'
        ]);
    }
    else {
        throw new Exception('Mailer failed to send');
    }


}
catch (Exception $e) {
    error_log("PHPMailer Error: " . $e->getMessage());
    error_log("PHPMailer Debug: " . $mail->ErrorInfo);

    echo json_encode([
        'success' => false,
        'message' => 'Message could not be sent. Please contact us directly via email or WhatsApp.'
    ]);
}
