<?php

return [
    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',
    'common' => [
        'or' => 'or',
        'continue_with_google' => 'Continue with Google',
        'show_password' => 'Show password',
        'password_strength_initial' => 'Password Strength: 0%',
        'language_label' => 'Language'
    ],
    'login' => [
        'title' => 'Discord | Login',
        'heading' => 'Welcome back!',
        'subheading' => "We're so excited to see you again!",
        'email_label' => 'Email',
        'password_label' => 'Password',
        'forgot_password' => 'Forgot your password?',
        'submit' => 'Log In',
        'footer_prompt' => 'Need an account?',
        'footer_link' => 'Register',
        'invalid_credentials' => 'Invalid email address or password.'
    ],
    'register' => [
        'step1_title' => 'Discord | Register Step 1',
        'step1_heading' => 'Create an account',
        'step1_subheading' => 'Step 1 of 2: Account credentials',
        'username_label' => 'Username',
        'email_label' => 'Email',
        'password_label' => 'Password',
        'password_confirmation_label' => 'Confirm password',
        'continue_step2' => 'Continue to Step 2',
        'step2_title' => 'Discord | Register Step 2',
        'step2_heading' => 'Secure your account',
        'step2_subheading' => 'Step 2 of 2: Security question',
        'security_question_label' => 'Security question',
        'security_question_placeholder' => 'Choose a security question',
        'security_answer_label' => 'Security answer',
        'back' => 'Back',
        'complete' => 'Complete Registration',
        'footer_prompt' => 'Already have an account?',
        'footer_link' => 'Log In',
        'step1_required' => 'Please complete Step 1 before continuing.',
        'session_expired' => 'Your registration session expired. Please start again.',
        'email_taken' => 'That email address is already registered.',
        'welcome' => 'Welcome to Discord, :handle!'
    ],
    'forgot' => [
        'title' => 'Discord | Account Recovery',
        'heading' => 'Recover your account',
        'subheading' => 'Step :step of 3: Password recovery',
        'email_label' => 'Registered email',
        'find_account' => 'Find Account',
        'security_question_for' => 'Security Question for :handle',
        'answer_label' => 'Your answer',
        'verify_answer' => 'Verify Answer',
        'different_email' => 'Use a different email',
        'new_password_label' => 'New password',
        'confirm_password_label' => 'Confirm new password',
        'reset_submit' => 'Reset Password',
        'footer_prompt' => 'Remembered your password?',
        'footer_link' => 'Back to Log In',
        'email_not_found' => 'No account was found with that email address.',
        'no_security_question' => 'This account has no security question. If you signed up with Google, use Sign in with Google.',
        'answer_mismatch' => 'The security answer does not match our records.',
        'password_must_differ' => 'Your new password must be different from your current password.',
        'reset_success' => 'Your password has been reset. You can now log in.'
    ],
    'google' => [
        'not_configured' => 'Google Sign-In is not set up. Please sign in with your email and password.',
        'failed' => 'Unable to complete Google Sign-In. Please try again.',
        'missing_email' => 'Google did not provide a valid email address.'
    ]
];
