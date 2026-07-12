<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/phpmailer/src/Exception.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';

// ── YOUR GMAIL SETTINGS ───────────────────────────────────────
define('MAIL_USERNAME', 'xedricandreiviar@gmail.com');   // ← your Gmail
define('MAIL_PASSWORD', 'khcd jiwg zjgb ohxr');   // ← App Password (with spaces is fine)
define('MAIL_NAME',     'Coffee Chapters');

function sendMail(string $toEmail, string $toName, string $subject, string $htmlBody): bool {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom(MAIL_USERNAME, MAIL_NAME);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer error: ' . $mail->ErrorInfo);
        return false;
    }
}

function verificationEmailHTML(string $name, string $link): string {
    return <<<HTML
    <!DOCTYPE html>
    <html>
    <head><meta charset="UTF-8"></head>
    <body style="margin:0;padding:0;background:#f5f0eb;font-family:'Helvetica Neue',Arial,sans-serif">
      <div style="max-width:520px;margin:40px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08)">
        <div style="background:#2f3133;padding:32px;text-align:center">
          <h1 style="margin:0;color:#fff;font-size:24px;font-weight:400;letter-spacing:1px">Coffee Chapters</h1>
          <p style="margin:6px 0 0;color:#c49a6c;font-size:13px;letter-spacing:2px;text-transform:uppercase">Email Verification</p>
        </div>
        <div style="padding:36px 40px">
          <p style="color:#2f3133;font-size:16px;margin:0 0 12px">Hi <strong>$name</strong>,</p>
          <p style="color:#666;font-size:14px;line-height:1.6;margin:0 0 28px">
            Thanks for signing up! Please verify your email address to activate your
            Coffee Chapters account. This link expires in <strong>24 hours</strong>.
          </p>
          <div style="text-align:center;margin-bottom:28px">
            <a href="$link"
               style="display:inline-block;background:#c49a6c;color:#fff;text-decoration:none;
                      padding:14px 36px;border-radius:8px;font-size:15px;font-weight:600;letter-spacing:.5px">
              Verify My Email
            </a>
          </div>
          <p style="color:#aaa;font-size:12px;text-align:center;margin:0">
            Or copy this link into your browser:<br>
            <a href="$link" style="color:#c49a6c;word-break:break-all">$link</a>
          </p>
        </div>
        <div style="background:#f5f0eb;padding:16px;text-align:center">
          <p style="color:#aaa;font-size:11px;margin:0">
            If you didn't create an account, you can safely ignore this email.
          </p>
        </div>
      </div>
    </body>
    </html>
    HTML;
}

function orderReceiptHTML(string $customerName, string $orderCode, array $items, float $subtotal, float $tax, float $deliveryFee, float $discount, float $total, string $paymentMethod, string $deliveryAddress): string {
    $itemRows = '';
    foreach ($items as $item) {
        $lineTotal = (float)($item['unit_price'] ?? 0) * (int)($item['quantity'] ?? 1);
        $itemRows .= "
        <tr>
          <td style='padding:8px 0;color:#333;font-size:14px'>{$item['item_name']}</td>
          <td style='padding:8px 0;color:#666;font-size:14px;text-align:center'>{$item['quantity']}</td>
          <td style='padding:8px 0;color:#333;font-size:14px;text-align:right'>&#8369;" . number_format($lineTotal, 2) . "</td>
        </tr>";
    }
    $taxLine    = $tax > 0 ? "<tr><td colspan='2' style='color:#666;font-size:13px;padding:4px 0'>VAT (12%)</td><td style='text-align:right;color:#666;font-size:13px;padding:4px 0'>&#8369;" . number_format($tax, 2) . "</td></tr>" : "<tr><td colspan='2' style='color:#666;font-size:13px;padding:4px 0'>VAT</td><td style='text-align:right;color:#28a745;font-size:13px;padding:4px 0'>Exempted</td></tr>";
    $discountLine = $discount > 0 ? "<tr><td colspan='2' style='color:#28a745;font-size:13px;padding:4px 0'>Discount (SC/PWD)</td><td style='text-align:right;color:#28a745;font-size:13px;padding:4px 0'>-&#8369;" . number_format($discount, 2) . "</td></tr>" : '';
    $method = strtoupper($paymentMethod);
    $date   = date('F j, Y \a\t g:i A');

    return <<<HTML
    <!DOCTYPE html><html><head><meta charset="UTF-8"></head>
    <body style="margin:0;padding:0;background:#f5f0eb;font-family:'Helvetica Neue',Arial,sans-serif">
      <div style="max-width:560px;margin:40px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08)">
        <div style="background:#2f3133;padding:32px;text-align:center">
          <h1 style="margin:0;color:#fff;font-size:24px;font-weight:400;letter-spacing:1px">Coffee Chapters</h1>
          <p style="margin:6px 0 0;color:#c49a6c;font-size:13px;letter-spacing:2px;text-transform:uppercase">Order Confirmation</p>
        </div>
        <div style="padding:36px 40px">
          <p style="color:#2f3133;font-size:16px;margin:0 0 4px">Hi <strong>$customerName</strong>,</p>
          <p style="color:#666;font-size:14px;margin:0 0 24px">Your order has been placed! Here's your receipt.</p>

          <div style="background:#f8f5f0;border-radius:10px;padding:16px 20px;margin-bottom:24px">
            <div style="display:flex;justify-content:space-between;margin-bottom:6px">
              <span style="color:#888;font-size:12px;text-transform:uppercase;letter-spacing:1px">Order Code</span>
              <span style="color:#c49a6c;font-weight:700;font-size:15px">$orderCode</span>
            </div>
            <div style="display:flex;justify-content:space-between;margin-bottom:6px">
              <span style="color:#888;font-size:12px;text-transform:uppercase;letter-spacing:1px">Date</span>
              <span style="color:#555;font-size:13px">$date</span>
            </div>
            <div style="display:flex;justify-content:space-between;margin-bottom:6px">
              <span style="color:#888;font-size:12px;text-transform:uppercase;letter-spacing:1px">Payment</span>
              <span style="color:#555;font-size:13px">$method</span>
            </div>
            <div style="display:flex;justify-content:space-between">
              <span style="color:#888;font-size:12px;text-transform:uppercase;letter-spacing:1px">Deliver To</span>
              <span style="color:#555;font-size:13px;text-align:right;max-width:300px">$deliveryAddress</span>
            </div>
          </div>

          <table style="width:100%;border-collapse:collapse;margin-bottom:20px">
            <thead>
              <tr style="border-bottom:2px solid #f0e8de">
                <th style="text-align:left;color:#888;font-size:12px;text-transform:uppercase;letter-spacing:1px;padding-bottom:8px">Item</th>
                <th style="text-align:center;color:#888;font-size:12px;text-transform:uppercase;letter-spacing:1px;padding-bottom:8px">Qty</th>
                <th style="text-align:right;color:#888;font-size:12px;text-transform:uppercase;letter-spacing:1px;padding-bottom:8px">Price</th>
              </tr>
            </thead>
            <tbody>$itemRows</tbody>
          </table>

          <table style="width:100%;border-collapse:collapse;border-top:1px solid #f0e8de;padding-top:12px">
            <tr><td colspan='2' style='color:#666;font-size:13px;padding:4px 0'>Subtotal (VAT ex.)</td><td style='text-align:right;color:#666;font-size:13px;padding:4px 0'>&#8369;$subtotal</td></tr>
            $taxLine
            <tr><td colspan='2' style='color:#666;font-size:13px;padding:4px 0'>Delivery Fee</td><td style='text-align:right;color:#666;font-size:13px;padding:4px 0'>&#8369;$deliveryFee</td></tr>
            $discountLine
            <tr style='border-top:2px solid #f0e8de'>
              <td colspan='2' style='color:#2f3133;font-size:16px;font-weight:700;padding-top:10px'>Total</td>
              <td style='text-align:right;color:#c49a6c;font-size:18px;font-weight:700;padding-top:10px'>&#8369;$total</td>
            </tr>
          </table>

          <div style="background:#fff8e1;border-left:4px solid #c49a6c;border-radius:4px;padding:12px 16px;margin-top:24px;font-size:13px;color:#856404">
            <strong>What's next?</strong> We'll prepare your order and update your status. Check your order at <a href="https://yourdomain.com/profile.html" style="color:#c49a6c">My Orders</a>.
          </div>
        </div>
        <div style="background:#f5f0eb;padding:16px;text-align:center">
          <p style="color:#aaa;font-size:11px;margin:0">Thank you for choosing Coffee Chapters ☕</p>
        </div>
      </div>
    </body></html>
    HTML;
}
?>