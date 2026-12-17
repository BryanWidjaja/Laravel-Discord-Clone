<?php

return [
    'tabs' => [
        'profile' => 'Server Profile',
        'channels' => 'Channel Management',
        'roles' => 'Roles',
        'members' => 'Members',
        'delete' => 'Delete Server'
    ],
    'menu' => [
        'invite_to_server' => 'Invite to Server',
        'server_settings' => 'Server Settings',
        'create_channel' => 'Create Channel',
        'leave_server' => 'Leave Server',
        'invite' => 'Invite',
        'open' => 'Server menu'
    ],
    'sidebar' => [
        'text_channels' => 'Text Channels',
        'create_channel' => 'Create Channel'
    ],
    'search_placeholder' => 'Search server messages...',
    'search_open' => 'Search messages',
    'message_channel_placeholder' => 'Message #:channel',
    'leave_modal' => [
        'title' => 'Leave :server',
        'owner_warning' => 'If other members remain in this server, you must transfer ownership first. If you are the last remaining member, leaving will permanently delete the server.',
        'member_confirm' => 'Are you sure you want to leave :server?',
        'cancel' => 'Cancel',
        'confirm' => 'Confirm Leave'
    ],
    'create_channel_modal' => [
        'title' => 'Create Text Channel',
        'name_label' => 'Channel name',
        'name_placeholder' => 'new-channel',
        'slug_hint' => 'Spaces are automatically converted to hyphens.',
        'cancel' => 'Cancel',
        'submit' => 'Create Channel'
    ],
    'invite_modal' => [
        'title' => 'Invite Friends to :server',
        'link_label' => 'Shareable invite link',
        'copy' => 'Copy',
        'expire_after' => 'Expire after',
        'expirations' => [
            'never' => 'Never',
            '30m' => '30 minutes',
            '1h' => '1 hour',
            '6h' => '6 hours',
            '12h' => '12 hours',
            '1d' => '1 day',
            '7d' => '7 days'
        ],
        'generate' => 'Generate New Link'
    ],
    'settings_modal' => [
        'title' => 'Server Settings: :server',
        'server_name' => 'Server name',
        'category' => 'Category',
        'description' => 'Description',
        'update_icon' => 'Update server icon (1:1)',
        'update_banner' => 'Update server banner (2:1)',
        'save_profile' => 'Save Server Profile',
        'rename' => 'Rename',
        'delete' => 'Delete',
        'delete_channel_confirm' => 'Delete #:channel and all its messages? This cannot be undone.',
        'delete_warning' => 'Permanently deleting :server removes all channels, messages, and invites.',
        'delete_permanently' => 'Delete Server Permanently'
    ],
    'kick_modal' => [
        'title_prefix' => "Kick '",
        'title_suffix' => "'",
        'confirm_prefix' => 'Are you sure you want to kick ',
        'confirm_middle' => ' from ',
        'confirm_suffix' => '? They will be able to rejoin with a new invite.',
        'cancel' => 'Cancel',
        'submit' => 'Kick'
    ],
    'transfer_modal' => [
        'title' => 'Transfer ownership',
        'confirm_prefix' => 'Transfer ownership of ',
        'confirm_middle' => ' to ',
        'confirm_suffix' => '?',
        'acknowledge_prefix' => 'I acknowledge that by transferring ownership of this server to ',
        'acknowledge_suffix' => ', it officially belongs to them.',
        'cancel' => 'Cancel',
        'submit' => 'Transfer ownership'
    ],
    'delete_modal' => [
        'title' => "Delete ':server'",
        'confirm_prefix' => 'Are you sure you want to delete ',
        'confirm_suffix' => '? This action cannot be undone.',
        'enter_name_label' => 'Enter server name',
        'cancel' => 'Cancel',
        'submit' => 'Delete server'
    ],
    'members' => [
        'no_roles' => 'No roles',
        'transfer_ownership' => 'Transfer Ownership',
        'kick' => 'Kick',
        'edit_roles' => 'Edit roles',
        'save_roles' => 'Save Roles'
    ],
    'roles' => [
        'new_name_placeholder' => 'New role name',
        'create' => 'Create Role',
        'empty' => 'This server has no roles yet. Everyone is a member.',
        'member_count' => ':count member|:count members',
        'up' => 'Up',
        'down' => 'Down',
        'edit' => 'Edit role',
        'role_name_aria' => 'Role name',
        'role_color_aria' => 'Role color',
        'hoist_label' => 'Display separately in the member list',
        'mentionable_label' => 'Allow anyone to @mention this role',
        'permissions_heading' => 'Permissions',
        'save' => 'Save Role',
        'delete' => 'Delete Role'
    ],
    'permissions' => [
        'administrator' => [
            'label' => 'Administrator',
            'description' => 'Grants every permission.'
        ],
        'manage_server' => [
            'label' => 'Manage Server',
            'description' => 'Edit the server profile.'
        ],
        'manage_roles' => [
            'label' => 'Manage Roles',
            'description' => 'Create, edit and assign roles below their own.'
        ],
        'manage_channels' => [
            'label' => 'Manage Channels',
            'description' => 'Create, rename and delete channels.'
        ],
        'kick_members' => [
            'label' => 'Kick Members',
            'description' => 'Remove members ranked below them.'
        ],
        'manage_messages' => [
            'label' => 'Manage Messages',
            'description' => 'Delete messages sent by others.'
        ],
        'pin_messages' => [
            'label' => 'Pin Messages',
            'description' => 'Pin and unpin channel messages.'
        ],
        'mention_everyone' => [
            'label' => 'Mention Everyone',
            'description' => 'Notify with @everyone, @here and any role.'
        ],
        'create_invite' => [
            'label' => 'Create Invite',
            'description' => 'Create invite links.'
        ]
    ],
    'invite_page' => [
        'title' => 'Discord | Server Invite',
        'invited_heading' => 'You have been invited to join',
        'invalid_heading' => 'Invalid Invite',
        'invalid_subheading' => 'This invite link is invalid or has expired.',
        'ask_fresh' => 'Ask a server member for a fresh invite code.',
        'return_to_discord' => 'Return to Discord',
        'members_count' => ':count Members',
        'already_joined' => 'Already Joined: Open Server',
        'accept_and_join' => 'Accept Invite & Join Server'
    ],
    'messages' => [
        'channel_created' => 'Channel #:name created.',
        'channel_renamed' => 'Channel renamed to #:name.',
        'channel_deleted' => 'Channel deleted.',
        'channel_minimum_one' => 'A server must keep at least one text channel.',
        'channel_name_alphanumeric' => 'Channel name must include letters or numbers.',
        'channel_name_duplicate' => 'A channel with that name already exists in this server.',
        'channel_name_taken' => 'Another channel already uses that name.',
        'server_created' => 'Server ":name" created!',
        'server_profile_updated' => 'Server profile updated.',
        'server_settings_saved' => 'Server settings saved.',
        'confirm_name_mismatch' => 'The server name you entered does not match.',
        'confirm_delete_required' => 'Transfer ownership to another member first, or confirm permanent deletion.',
        'server_deleted' => 'Server deleted.',
        'server_deleted_flash' => 'Server ":name" has been deleted.',
        'server_left' => 'You have left the server.',
        'server_left_and_deleted' => 'You were the last member, so the server was deleted.',
        'not_a_member' => 'You are not a member of this server.',
        'transfer_before_leaving' => 'Transfer server ownership to another member before leaving.',
        'invite_generated' => 'New invite link generated: :code',
        'invite_invalid' => 'This server invite is invalid or has expired.',
        'joined_server' => 'Joined :name!',
        'member_roles_updated' => 'Member roles updated.',
        'cannot_kick_owner' => 'Cannot kick the server owner.',
        'use_leave_server' => 'Use Leave Server to exit this server.',
        'cannot_kick_higher' => 'You can only kick members ranked below you.',
        'member_removed_json' => 'Member removed from server.',
        'member_kicked_flash' => 'Member kicked from server.',
        'ownership_transferred' => 'Ownership transferred to :name.',
        'only_owner_transfer' => 'Only the server owner can transfer ownership.',
        'already_owner' => 'You already own this server.',
        'target_not_member' => 'The target user must be a member of this server.',
        'role_created' => 'Role created.',
        'role_saved' => 'Role saved.',
        'role_deleted' => 'Role deleted.',
        'role_order_saved' => 'Role order saved.',
        'roles_must_belong' => 'Every role must belong to this server.',
        'manage_lower_roles_only' => 'You can only manage roles below your highest role.',
        'grant_own_permissions_only' => 'You can only grant permissions you have.'
    ]
];
