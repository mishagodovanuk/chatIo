<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Users\ListChatUsers;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly ListChatUsers $listChatUsers,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Chat/Index', [
            'users' => $this->listChatUsers->execute($request->user()),
        ]);
    }
}
