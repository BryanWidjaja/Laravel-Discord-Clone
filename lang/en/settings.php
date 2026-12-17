<?php

return [
    'title' => 'Discord | User Settings',
    'language_title' => 'Discord | Language',
    'nav' => [
        'user_settings' => 'User settings',
        'my_account' => 'My account',
        'app_settings' => 'App Settings',
        'language' => 'Language',
        'log_out' => 'Log Out',
        'close' => 'Close settings'
    ],
    'profile' => [
        'avatar_label' => 'Profile picture (1:1)',
        'remove_avatar' => 'Remove current avatar',
        'banner_label' => 'Profile banner (2:1)',
        'remove_banner' => 'Remove current banner',
        'username' => 'Username',
        'display_name' => 'Display name',
        'about_me' => 'About me',
        'email' => 'Email',
        'reveal' => 'Reveal',
        'save_changes' => 'Save Changes',
        'updated' => 'Profile settings updated!'
    ],
    'security' => [
        'heading' => 'Password and Security',
        'description_with_question' => 'Step 1: Verify your security question. Step 2: Choose a new password (must differ from your current password).',
        'description_without_question' => 'Choose a new password. You can then also sign in with your email and this password.',
        'question_label' => 'Question:',
        'answer_placeholder' => 'Enter your security answer',
        'verify_answer' => 'Verify Answer',
        'new_password_placeholder' => 'New password',
        'confirm_password_placeholder' => 'Confirm new password',
        'update_password' => 'Update Password',
        'not_configured' => 'Security question is not configured for this account.',
        'answer_mismatch_json' => 'Security answer does not match.',
        'answer_incorrect' => 'The security answer is incorrect.',
        'answer_verified' => 'Security answer verified. You may now set a new password.',
        'verify_before_change' => 'Please verify your security question before changing your password.',
        'password_same' => 'Your new password cannot be the same as your current password.',
        'password_updated' => 'Your password has been updated!'
    ],
    'delete_account' => [
        'heading' => 'Delete Account',
        'owns_servers_notice' => 'You currently own :count server(s). You must transfer ownership of all owned servers before deleting your account.',
        'warning' => 'Deleting your account is permanent and cannot be undone.',
        'confirm_username_label' => 'Type your username (:username) to confirm',
        'confirm_password_label' => 'Enter your password to confirm',
        'submit' => 'Delete Account Permanently',
        'owns_servers_error' => 'You still own one or more servers. Transfer ownership of all owned servers before deleting your account.',
        'username_mismatch' => 'The username you typed does not match your username.',
        'deleted' => 'Your account has been permanently deleted.'
    ],
    'language' => [
        'heading' => 'Language',
        'select_heading' => 'Select a Language',
        'description' => 'Choose the language you want Discord to display.',
        'updated' => 'Language updated to :language.',
        'names' => [
            'en' => 'English, US',
            'id' => 'Indonesian'
        ]
    ]
];
