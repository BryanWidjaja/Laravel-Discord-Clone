<?php

namespace Database\Seeders;

use App\Enums\ChatRoomType;
use App\Enums\FriendshipStatus;
use App\Enums\MessageType;
use App\Enums\PresenceStatus;
use App\Enums\SecurityQuestion;
use App\Enums\ServerCategory;
use App\Models\Channel;
use App\Models\ChatRoom;
use App\Models\ChatRoomParticipant;
use App\Models\Friendship;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\Server;
use App\Models\ServerInvite;
use App\Models\ServerMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    private const GENERAL_CHANNEL_NAME = 'general';

    public function run(): void
    {
        $demoUsers = $this->createDemoUsers();
        $bryan = $demoUsers['bryan'];
        $tester = $demoUsers['tester'];

        $this->createFriendship($bryan, $tester);
        $this->createDirectRoom($bryan, $tester);

        $serverDefinitions = [
            [
                'owner' => $bryan,
                'name' => 'Pixel Raiders Arena',
                'description' => 'Competitive indie gaming, strategy discussions, '
                    . 'and nightly tournaments.',
                'category' => ServerCategory::Gaming,
                'channels' => ['general', 'matchmaking', 'clips'],
                'invite_code' => 'PIXELRAIDERS',
                'members' => [$tester],
            ],
            [
                'owner' => $tester,
                'name' => 'Lo-Fi Beats Studio',
                'description' => 'Share playlists, chill beats, and music production tips.',
                'category' => ServerCategory::Music,
                'channels' => ['general', 'song-requests', 'vinyl-talk'],
                'invite_code' => 'LOFIBEATS',
                'members' => [$bryan],
            ],
            [
                'owner' => $bryan,
                'name' => 'WebProg Study Hall',
                'description' => 'Laravel 11, Bootstrap 5, MySQL, and WebSocket '
                    . 'study group for students.',
                'category' => ServerCategory::Education,
                'channels' => ['general', 'laravel-help', 'resources'],
                'invite_code' => 'WEBPROGSTUDY',
                'members' => [$tester],
            ],
        ];

        foreach ($serverDefinitions as $definition) {
            $this->createServer($definition);
        }
    }

    private function createDemoUsers(): array
    {
        $demoProfiles = [
            [
                'username' => 'bryan',
                'discriminator' => '1001',
                'display_name' => 'Bryan',
                'email' => 'bryan@discord.com',
                'password' => 'bryan123',
                'bio' => 'Full-stack builder and night owl.'
            ],
            [
                'username' => 'tester',
                'discriminator' => '2002',
                'display_name' => 'Tester',
                'email' => 'tester@discord.com',
                'password' => 'tester123',
                'bio' => 'Breaks things so you do not have to.'
            ]
        ];

        $demoUsers = [];

        foreach ($demoProfiles as $profile) {
            $demoUsers[$profile['username']] = User::create([
                'username' => $profile['username'],
                'discriminator' => $profile['discriminator'],
                'display_name' => $profile['display_name'],
                'email' => $profile['email'],
                'password' => Hash::make($profile['password']),
                'bio' => $profile['bio'],
                'security_question' => SecurityQuestion::FirstPet->value,
                'security_answer_hash' => Hash::make('wumpus'),
                'presence_status' => PresenceStatus::Offline,
                'last_active_at' => now()
            ]);
        }

        return $demoUsers;
    }

    private function createFriendship(User $requester, User $friend): void
    {
        [$lowId, $highId] = Friendship::orderedPair($requester->id, $friend->id);

        Friendship::create([
            'user_one_id' => $lowId,
            'user_two_id' => $highId,
            'requester_id' => $requester->id,
            'status' => FriendshipStatus::Accepted,
        ]);
    }

    private function createDirectRoom(User $bryan, User $tester): void
    {
        $directRoom = ChatRoom::create([
            'type' => ChatRoomType::Dm,
            'dm_key' => ChatRoom::buildDmKey($bryan->id, $tester->id),
            'creator_id' => $bryan->id,
        ]);

        ChatRoomParticipant::create(['chat_room_id' => $directRoom->id, 'user_id' => $bryan->id]);
        ChatRoomParticipant::create(['chat_room_id' => $directRoom->id, 'user_id' => $tester->id]);

        Message::create([
            'user_id' => $bryan->id,
            'chat_room_id' => $directRoom->id,
            'content' => 'Hey Tester, how is the new project coming along?',
            'message_type' => MessageType::Text,
            'created_at' => now()->subMinutes(45),
            'updated_at' => now()->subMinutes(45),
        ]);

        Message::create([
            'user_id' => $tester->id,
            'chat_room_id' => $directRoom->id,
            'content' => 'Going great! Just pushed the latest real-time chat updates.',
            'message_type' => MessageType::Text,
            'created_at' => now()->subMinutes(40),
            'updated_at' => now()->subMinutes(40),
        ]);
    }

    private function createServer(array $definition): void
    {
        $server = Server::create([
            'owner_id' => $definition['owner']->id,
            'name' => $definition['name'],
            'description' => $definition['description'],
            'category' => $definition['category'],
        ]);

        ServerMember::create([
            'server_id' => $server->id,
            'user_id' => $definition['owner']->id,
        ]);

        foreach ($definition['members'] as $member) {
            ServerMember::create([
                'server_id' => $server->id,
                'user_id' => $member->id,
            ]);
        }

        ServerInvite::create([
            'server_id' => $server->id,
            'inviter_id' => $definition['owner']->id,
            'code' => $definition['invite_code'],
            'expires_at' => null,
        ]);

        $generalChannel = null;

        foreach ($definition['channels'] as $channelName) {
            $channel = Channel::create([
                'server_id' => $server->id,
                'name' => $channelName,
            ]);

            if ($channelName === self::GENERAL_CHANNEL_NAME) {
                $generalChannel = $channel;
            }
        }

        if ($generalChannel !== null) {
            $this->createWelcomeConversation($server, $generalChannel, $definition);
        }
    }

    private function createWelcomeConversation(
        Server $server,
        Channel $generalChannel,
        array $definition
    ): void {
        $owner = $definition['owner'];
        $firstMember = $definition['members'][0];

        $firstMessage = Message::create([
            'user_id' => $owner->id,
            'channel_id' => $generalChannel->id,
            'content' => 'Welcome to ' . $server->name . '! Feel free to say hi in #general.',
            'message_type' => MessageType::Text,
            'created_at' => now()->subHours(4),
            'updated_at' => now()->subHours(4),
        ]);

        $secondMessage = Message::create([
            'user_id' => $owner->id,
            'channel_id' => $generalChannel->id,
            'content' => 'Remember to check out the other channels and invite your friends.',
            'message_type' => MessageType::Text,
            'created_at' => now()->subHours(3)->subMinutes(45),
            'updated_at' => now()->subHours(3)->subMinutes(45),
        ]);

        $replyMessage = Message::create([
            'user_id' => $firstMember->id,
            'channel_id' => $generalChannel->id,
            'reply_to_message_id' => $firstMessage->id,
            'content' => 'Glad to be here @' . $owner->username
                . '! Everything looks super clean.',
            'message_type' => MessageType::Text,
            'created_at' => now()->subMinutes(25),
            'updated_at' => now()->subMinutes(25),
        ]);

        MessageReaction::create([
            'message_id' => $firstMessage->id,
            'user_id' => $firstMember->id,
            'emoji' => "\u{1F525}",
        ]);

        MessageReaction::create([
            'message_id' => $secondMessage->id,
            'user_id' => $firstMember->id,
            'emoji' => "\u{1F44D}",
        ]);

        MessageReaction::create([
            'message_id' => $replyMessage->id,
            'user_id' => $owner->id,
            'emoji' => "\u{2764}\u{FE0F}",
        ]);
    }
}
