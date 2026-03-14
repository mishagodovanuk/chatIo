<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Messaging\GetConversationForView;
use App\Application\Messaging\SendMessageAndBroadcast;
use App\Application\Users\ListChatUsers;
use App\Http\Requests\StoreMessageRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    public function __construct(
        private readonly GetConversationForView $conversationForView,
        private readonly SendMessageAndBroadcast $sendMessageAndBroadcast,
    ) {}

    public function index(Request $request, User $user): Response
    {
        $authUser = $request->user();
        $data = $this->conversationForView->execute($authUser, $user);
        $users = app(ListChatUsers::class)->execute($authUser);

        return Inertia::render('Chat/Conversation', [
            ...$data,
            'users' => $users,
        ]);
    }

    public function store(StoreMessageRequest $request): RedirectResponse
    {
        $files = array_values($request->file('attachments') ?? []);
        $validated = $request->validated();
        unset($validated['attachments']);
        $validated['body'] = $validated['body'] ?? '';

        $this->sendMessageAndBroadcast->execute($request->user()->id, $validated, $files);

        return back();
    }
}
