<?php

return [
    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    'login' => [
        'title' => 'Sign In',
        'subtitle' => 'Management & Billing Platform',
        'login_placeholder' => 'Email, Username or Mobile',
        'password_placeholder' => 'Password',
        'toggle_password' => 'Show / Hide Password',
        'remember' => 'Remember me',
        'forgot_password' => 'Forgot password?',
        'submit' => 'SIGN IN',
        'submitting' => 'Signing in...',
    ],

    'change_password' => [
        'title' => 'Change Temporary Password',
        'heading' => 'Temporary Password',
        'description' => 'For security reasons, set a new permanent password to continue.',
        'current_password' => 'Current Password (Temporary)',
        'new_password' => 'New Permanent Password',
        'confirm_password' => 'Confirm New Password',
        'submit' => 'Update Password & Sign In',
    ],

    'confirm_password' => [
        'title' => 'Confirm password',
        'subtitle' => 'Confirm your password to continue',
        'heading' => 'Confirm password',
        'description' => 'This is a secure area. Please confirm your password before continuing.',
        'password' => 'Password',
        'submit' => 'Confirm',
    ],

    'forgot_password' => [
        'title' => 'Recover Password',
        'subtitle' => 'Recover access to your account',
        'heading' => 'Recover password',
        'description' => 'Enter your email or mobile number to receive a recovery code by SMS or a reset link by email.',
        'email_or_phone' => 'Email or Mobile',
        'placeholder' => 'your@email.com or 841234567',
        'submit' => 'Continue (Email or SMS)',
        'back_to_login' => 'Back to login',
    ],

    'reset_password' => [
        'title' => 'Reset password',
        'subtitle' => 'Create a new secure password for your account',
        'heading' => 'New password',
        'description' => 'Confirm your email and set your new password.',
        'email' => 'Email',
        'password' => 'Password',
        'confirm_password' => 'Confirm password',
        'submit' => 'Save new password',
    ],

    'verify' => [
        'title' => 'Verify email',
        'subtitle' => 'Confirm your email address',
        'heading' => 'Verify email',
        'description' => 'Before continuing, please check if you received a confirmation link in your email.',
        'resent' => 'A new verification link has been sent to your email.',
        'resend' => 'Resend verification link',
    ],

    'verify_email' => [
        'title' => 'Verify email',
        'subtitle' => 'Confirm your account to continue',
        'heading' => 'Verify email',
        'description' => 'Before continuing, please confirm the email address used to create your account.',
        'notice' => 'We sent a link to your email address. Click the link to activate your account before continuing to use ZBIZ+.',
        'resend' => 'Resend verification email',
        'logout' => 'Log out',
    ],

    'verify_otp' => [
        'title' => 'Verify SMS Code',
        'subtitle' => 'Password reset with SMS code',
        'heading' => 'Verification Code',
        'description_html' => 'Enter the 6-digit code sent by SMS to <strong class="text-sky-600 font-mono">:phone</strong>.',
        'otp_label' => 'SMS Code (6 Digits)',
        'new_password' => 'New Password',
        'password_placeholder' => 'Minimum 8 characters',
        'confirm_password' => 'Confirm New Password',
        'confirm_placeholder' => 'Repeat the new password',
        'submit' => 'Save New Password',
        'resend' => 'Resend Code',
        'go_to_login' => 'Go to Login',
    ],
];
