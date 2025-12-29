<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class TestEmailController extends Controller
{
    use ApiResponse;

    /**
     * Send a test email to verify SMTP configuration
     * Only available in non-production environments
     */
    public function sendTest(Request $request)
    {
        // Only allow in non-production
        if (config('app.env') === 'production') {
            return $this->forbidden('Test email endpoint is disabled in production');
        }

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors());
        }

        try {
            Mail::raw('This is a test email from DPSA Tracking System. If you received this, your email configuration is working correctly!', function ($message) use ($request) {
                $message->to($request->email)
                    ->subject('Test Email - DPSA Tracking System');
            });

            return $this->success([
                'email' => $request->email,
                'mail_driver' => config('mail.default'),
                'mail_host' => config('mail.mailers.smtp.host'),
            ], 'Test email sent successfully! Check your inbox.');

        } catch (\Exception $e) {
            return $this->error('Failed to send email: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get current email configuration (non-sensitive info only)
     */
    public function getConfig(Request $request)
    {
        return $this->success([
            'mail_driver' => config('mail.default'),
            'mail_host' => config('mail.mailers.smtp.host'),
            'mail_port' => config('mail.mailers.smtp.port'),
            'mail_encryption' => config('mail.mailers.smtp.encryption'),
            'mail_from_address' => config('mail.from.address'),
            'mail_from_name' => config('mail.from.name'),
            'frontend_url' => config('app.frontend_url'),
        ], 'Email configuration retrieved');
    }
}
