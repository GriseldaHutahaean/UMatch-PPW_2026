<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DirectChatController extends Controller
{
    /** @var list<string> */
    private array $chatRoles = ['customer', 'umkm', 'investor'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeRole = $this->activeRole($request);
        $validated = $request->validate([
            'type' => ['nullable', Rule::in($this->recipientRolesFor($activeRole))],
        ]);
        $chatType = $validated['type'] ?? null;
        $otherRole = $activeRole === 'umkm' ? $chatType : 'umkm';

        $conversations = $this->conversationQuery($user, $activeRole, $otherRole)
            ->with(['participantOne', 'participantTwo', 'latestMessage.sender'])
            ->withCount(['messages as unread_messages_count' => fn ($query) => $query
                ->whereNull('read_at')
                ->where('sender_id', '<>', $user->getKey())])
            ->orderByDesc('last_message_at')
            ->paginate(20)
            ->withQueryString();

        return view($this->viewFor($activeRole, 'index'), compact('conversations', 'chatType', 'activeRole'));
    }

    public function create(Request $request): View
    {
        $activeRole = $this->activeRole($request);
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $recipients = $this->recipientQuery($request->user(), $activeRole, $validated['q'] ?? null)->get();

        return view($this->viewFor($activeRole, 'create'), compact('recipients', 'activeRole'));
    }

    public function start(Request $request, User $user): RedirectResponse
    {
        $sender = $request->user();
        $senderRole = $this->activeRole($request);
        $allowedRecipientRoles = $this->recipientRolesFor($senderRole);
        $validated = $request->validate([
            'role' => ['nullable', Rule::in($allowedRecipientRoles)],
        ]);
        $recipientRole = $this->recipientRole($user, $validated['role'] ?? null, $allowedRecipientRoles);

        abort_if($sender->is($user), 422, 'Kamu tidak dapat mengirim chat ke akun sendiri.');
        abort_unless($recipientRole !== null, 403, 'Chat hanya tersedia antara UMKM dengan Customer atau Investor.');

        [$firstParticipant, $secondParticipant] = $this->participantPair(
            [$sender->getKey(), $senderRole],
            [$user->getKey(), $recipientRole],
        );
        $conversation = Conversation::firstOrCreate([
            'participant_one_id' => $firstParticipant[0],
            'participant_one_role' => $firstParticipant[1],
            'participant_two_id' => $secondParticipant[0],
            'participant_two_role' => $secondParticipant[1],
        ], ['last_message_at' => now()]);

        return redirect()->route('chat.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $user = $request->user();
        $activeRole = $this->activeRole($request);
        $this->authorizeParticipant($user, $activeRole, $conversation);
        $conversation->load(['participantOne', 'participantTwo', 'messages.sender']);
        $conversation->messages()->whereNull('read_at')->where('sender_id', '<>', $user->getKey())->update(['read_at' => now()]);

        $otherRole = $activeRole === 'umkm' ? null : 'umkm';
        $conversations = $this->conversationQuery($user, $activeRole, $otherRole)
            ->with(['participantOne', 'participantTwo', 'latestMessage.sender'])
            ->withCount(['messages as unread_messages_count' => fn ($query) => $query
                ->whereNull('read_at')
                ->where('sender_id', '<>', $user->getKey())])
            ->orderByDesc('last_message_at')
            ->get();

        return view($this->viewFor($activeRole, 'show'), compact('conversation', 'conversations', 'activeRole'));
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();
        $activeRole = $this->activeRole($request);
        $this->authorizeParticipant($user, $activeRole, $conversation);
        $conversation->messages()->whereNull('read_at')->where('sender_id', '<>', $user->getKey())->update(['read_at' => now()]);

        return response()->json([
            'messages' => $conversation->messages()->with('sender')->get()->map(fn ($message): array => [
                'id' => $message->getKey(),
                'sender_id' => $message->sender_id,
                'message' => $message->message,
                'sent_at' => $message->sent_at?->format('d M Y, H:i'),
                'is_mine' => $message->sender_id === $user->getKey(),
            ]),
        ]);
    }

    public function store(Request $request, Conversation $conversation): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $activeRole = $this->activeRole($request);
        $this->authorizeParticipant($user, $activeRole, $conversation);
        $validated = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        $message = trim($validated['message']);

        abort_if($message === '', 422, 'Pesan tidak boleh kosong.');

        $conversation->messages()->create([
            'sender_id' => $user->getKey(),
            'sender_role' => $activeRole,
            'message' => $message,
            'sent_at' => now(),
        ]);
        $conversation->update(['last_message_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Pesan berhasil dikirim.'], 201);
        }

        return redirect()->route('chat.show', $conversation)->with('status', 'Pesan berhasil dikirim.');
    }

    private function activeRole(Request $request): string
    {
        $role = $request->session()->get('selected_role');
        $user = $request->user();

        abort_unless(is_string($role) && in_array($role, $this->chatRoles, true) && $user->hasRole($role), 403, 'Role aktif tidak valid.');

        return $role;
    }

    /** @return list<string> */
    private function recipientRolesFor(string $activeRole): array
    {
        return $activeRole === 'umkm' ? ['customer', 'investor'] : ['umkm'];
    }

    private function recipientRole(User $user, ?string $requestedRole, array $allowedRoles): ?string
    {
        $roles = $user->roles()->whereIn('nama_role', $allowedRoles)->orderBy('roles.role_id')->pluck('nama_role');

        if ($requestedRole !== null && $roles->contains($requestedRole)) {
            return $requestedRole;
        }

        return $roles->count() === 1 ? $roles->first() : null;
    }

    private function recipientQuery(User $user, string $activeRole, ?string $search): Builder
    {
        return User::query()
            ->where('user_id', '<>', $user->getKey())
            ->whereHas('roles', fn ($query) => $query->whereIn('nama_role', $this->recipientRolesFor($activeRole)))
            ->when($search !== null && trim($search) !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('nama', 'like', '%'.trim($search).'%')
                    ->orWhere('email', 'like', '%'.trim($search).'%');
            }))
            ->with('roles')
            ->orderBy('nama');
    }

    private function conversationQuery(User $user, string $activeRole, ?string $otherRole): Builder
    {
        $query = Conversation::query()->where(function ($query) use ($user, $activeRole): void {
            $query->where(function ($query) use ($user, $activeRole): void {
                $query->where('participant_one_id', $user->getKey())->where('participant_one_role', $activeRole);
            })->orWhere(function ($query) use ($user, $activeRole): void {
                $query->where('participant_two_id', $user->getKey())->where('participant_two_role', $activeRole);
            });
        });

        return $query->when($otherRole !== null, function ($query) use ($user, $otherRole): void {
            $query->where(function ($query) use ($user, $otherRole): void {
                $query->where(function ($query) use ($user, $otherRole): void {
                    $query->where('participant_one_id', $user->getKey())->where('participant_two_role', $otherRole);
                })->orWhere(function ($query) use ($user, $otherRole): void {
                    $query->where('participant_two_id', $user->getKey())->where('participant_one_role', $otherRole);
                });
            });
        });
    }

    private function authorizeParticipant(User $user, string $activeRole, Conversation $conversation): void
    {
        $otherRole = $conversation->participant_one_id === $user->getKey()
            ? $conversation->participant_two_role
            : $conversation->participant_one_role;

        abort_unless(
            ($conversation->participant_one_id === $user->getKey() && $conversation->participant_one_role === $activeRole)
                || ($conversation->participant_two_id === $user->getKey() && $conversation->participant_two_role === $activeRole),
            403,
        );
        abort_unless(in_array($otherRole, $this->recipientRolesFor($activeRole), true), 403);
    }

    /** @param array{0: int, 1: string} $firstParticipant @param array{0: int, 1: string} $secondParticipant @return array{0: array{0: int, 1: string}, 1: array{0: int, 1: string}} */
    private function participantPair(array $firstParticipant, array $secondParticipant): array
    {
        return $firstParticipant[0] < $secondParticipant[0]
            ? [$firstParticipant, $secondParticipant]
            : [$secondParticipant, $firstParticipant];
    }

    private function viewFor(string $activeRole, string $page): string
    {
        return 'chat.'.$activeRole.'.'.$page;
    }
}
