<?php

namespace App\Http\Controllers;

use App\Enums\ActionStatus;
use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class NotificationBadgeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $user = Auth::user();

        $unreadChat = $user->chatMessages()
            ->where('chat_messages.sender_role', ChatMessage::SENDER_CLIENT)
            ->whereNull('chat_messages.read_by_freelancer_at')
            ->whereNull('chat_messages.deleted_for_everyone_at')
            ->whereNull('chat_messages.hidden_for_freelancer_at')
            ->count();

        $pendingApprovals = $user->agentActions()
            ->where('agent_actions.status', ActionStatus::PENDING_APPROVAL->value)
            ->count();

        return response()
            ->json([
                'unread_chat' => $unreadChat,
                'pending_approvals' => $pendingApprovals,
                'total' => $unreadChat + $pendingApprovals,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
