<?php
/**
 * Email Template Helper
 * Reusable email sending utility with templates
 * 
 * Usage:
 * EmailTemplate::sendAdminCredentials($email, $company_name, $password);
 * EmailTemplate::sendWelcome($email, $name);
 * EmailTemplate::sendPasswordReset($email, $reset_url);
 */

class EmailTemplate {

    const FROM_EMAIL = 'noreply@findoraa.com';
    const FROM_NAME = 'FINDORAA CRM';

    /**
     * Send admin credentials email
     */
    public static function sendAdminCredentials($email, $company_name, $password) {
        $subject = 'Your FINDORAA CRM Account';
        
        $body = self::getTemplate('admin-credentials', [
            'company_name' => $company_name,
            'email' => $email,
            'password' => $password,
            'login_url' => self::getBaseUrl() . '/login.html'
        ]);

        return self::send($email, $subject, $body);
    }

    /**
     * Send welcome email
     */
    public static function sendWelcome($email, $name) {
        $subject = 'Welcome to FINDORAA CRM';
        
        $body = self::getTemplate('welcome', [
            'name' => $name,
            'dashboard_url' => self::getBaseUrl() . '/index.html'
        ]);

        return self::send($email, $subject, $body);
    }

    /**
     * Send password reset email
     */
    public static function sendPasswordReset($email, $reset_url) {
        $subject = 'Reset Your FINDORAA CRM Password';
        
        $body = self::getTemplate('password-reset', [
            'reset_url' => $reset_url
        ]);

        return self::send($email, $subject, $body);
    }

    /**
     * Send deal notification
     */
    public static function sendDealNotification($email, $deal_data) {
        $subject = 'New Deal Created: ' . htmlspecialchars($deal_data['unit_name']);
        
        $body = self::getTemplate('deal-notification', [
            'unit_name' => $deal_data['unit_name'],
            'amount' => $deal_data['amount'],
            'commission' => $deal_data['commission'],
            'agent_name' => $deal_data['agent_name'],
            'deal_date' => $deal_data['deal_date']
        ]);

        return self::send($email, $subject, $body);
    }

    /**
     * Send invoice/receipt
     */
    public static function sendInvoice($email, $invoice_data) {
        $subject = 'Invoice #' . htmlspecialchars($invoice_data['invoice_id']);
        
        $body = self::getTemplate('invoice', [
            'invoice_id' => $invoice_data['invoice_id'],
            'company_name' => $invoice_data['company_name'],
            'amount' => $invoice_data['amount'],
            'due_date' => $invoice_data['due_date'],
            'items' => $invoice_data['items']
        ]);

        return self::send($email, $subject, $body);
    }

    /**
     * Get template content
     */
    private static function getTemplate($template_name, $variables = []) {
        switch ($template_name) {
            case 'admin-credentials':
                return self::templateAdminCredentials($variables);
            case 'welcome':
                return self::templateWelcome($variables);
            case 'password-reset':
                return self::templatePasswordReset($variables);
            case 'deal-notification':
                return self::templateDealNotification($variables);
            case 'invoice':
                return self::templateInvoice($variables);
            default:
                return '';
        }
    }

    /**
     * Admin credentials template
     */
    private static function templateAdminCredentials($vars) {
        $company = htmlspecialchars($vars['company_name'] ?? '');
        $email = htmlspecialchars($vars['email'] ?? '');
        $password = $vars['password'] ?? '';
        $login_url = htmlspecialchars($vars['login_url'] ?? '');

        return <<<EOT
Hello,

Your company account has been created successfully on FINDORAA CRM.

Company: {$company}

LOGIN CREDENTIALS:
Email: {$email}
Password: {$password}

You can log in here: {$login_url}

IMPORTANT SECURITY NOTES:
1. Please change your password immediately after first login
2. Do not share your credentials with anyone
3. Enable two-factor authentication if available
4. Keep your password secure and unique

If you did not request this account, please contact support immediately.

Need Help?
Contact our support team: support@findoraa.com

Regards,
FINDORAA CRM Team
www.findoraa.com
EOT;
    }

    /**
     * Welcome template
     */
    private static function templateWelcome($vars) {
        $name = htmlspecialchars($vars['name'] ?? '');
        $dashboard_url = htmlspecialchars($vars['dashboard_url'] ?? '');

        return <<<EOT
Hello {$name},

Welcome to FINDORAA CRM! Your account is now active and ready to use.

GET STARTED:
1. Log in to your dashboard: {$dashboard_url}
2. Set up your team members
3. Create your first project
4. Start tracking units and deals

DOCUMENTATION & TUTORIALS:
Visit our help center for guides and tutorials.

Have Questions?
Our support team is here to help: support@findoraa.com

Happy selling!
The FINDORAA Team
EOT;
    }

    /**
     * Password reset template
     */
    private static function templatePasswordReset($vars) {
        $reset_url = htmlspecialchars($vars['reset_url'] ?? '');

        return <<<EOT
Hello,

We received a request to reset your FINDORAA CRM password.

RESET YOUR PASSWORD:
Click the link below to create a new password:
{$reset_url}

This link expires in 1 hour.

DIDN'T REQUEST THIS?
If you didn't request a password reset, you can safely ignore this email.
Your password will remain unchanged.

SECURITY TIP:
Never share your password with anyone. FINDORAA staff will never ask for your password.

Need Help?
Contact support: support@findoraa.com

Regards,
FINDORAA Security Team
EOT;
    }

    /**
     * Deal notification template
     */
    private static function templateDealNotification($vars) {
        $unit = htmlspecialchars($vars['unit_name'] ?? '');
        $amount = htmlspecialchars($vars['amount'] ?? '0');
        $commission = htmlspecialchars($vars['commission'] ?? '0');
        $agent = htmlspecialchars($vars['agent_name'] ?? '');
        $date = htmlspecialchars($vars['deal_date'] ?? '');

        return <<<EOT
Hello,

A new deal has been recorded in FINDORAA CRM:

DEAL DETAILS:
Unit: {$unit}
Sale Amount: \${$amount}
Commission: \${$commission}
Assigned Agent: {$agent}
Deal Date: {$date}

View full details in your dashboard.

Regards,
FINDORAA CRM
EOT;
    }

    /**
     * Invoice template
     */
    private static function templateInvoice($vars) {
        $invoice_id = htmlspecialchars($vars['invoice_id'] ?? '');
        $company = htmlspecialchars($vars['company_name'] ?? '');
        $amount = htmlspecialchars($vars['amount'] ?? '0');
        $due_date = htmlspecialchars($vars['due_date'] ?? '');

        $items_html = '';
        foreach ($vars['items'] ?? [] as $item) {
            $description = htmlspecialchars($item['description'] ?? '');
            $price = htmlspecialchars($item['price'] ?? '0');
            $items_html .= "{$description}: \${$price}\n";
        }

        return <<<EOT
INVOICE #{$invoice_id}

Company: {$company}
Invoice Date: " . date('Y-m-d') . "
Due Date: {$due_date}

ITEMS:
{$items_html}

TOTAL AMOUNT DUE: \${$amount}

Payment is due by the date listed above.
Thank you for your business!

Regards,
FINDORAA CRM
EOT;
    }

    /**
     * Send email
     */
    private static function send($to, $subject, $body, $headers = null) {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            error_log("Invalid email address: {$to}");
            return false;
        }

        if (!$headers) {
            $headers = "From: " . self::FROM_EMAIL . "\r\n";
            $headers .= "Reply-To: " . self::FROM_EMAIL . "\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $headers .= "X-Mailer: FINDORAA CRM\r\n";
        }

        $subject = "=?UTF-8?B?" . base64_encode($subject) . "?=";

        $result = mail($to, $subject, $body, $headers);

        if ($result) {
            error_log("Email sent successfully to: {$to}");
        } else {
            error_log("Failed to send email to: {$to}");
        }

        return $result;
    }

    /**
     * Get base URL
     */
    private static function getBaseUrl() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $protocol . '://' . $host;
    }
}
