<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Pesan antara investor dan UMKM. Investor memulai percakapan dari UMKM
 * terverifikasi, lalu kedua pihak dapat saling berbalas pesan.
 */
class InvestorMessageController extends Controller
{
    public function index(Request $request): View
    {
        return view('investor.messages', [
            'conversations' => $this->conversationsOf($request->user()),
            'active' => null,
            'messages' => collect(),
        ]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $user = $request->user();

        $this->authorizeConversation($user, $conversation);

        $conversation->messages()
            ->whereNull('dibaca_pada')
            ->where('sender_user_id', '!=', $user->getKey())
            ->update(['dibaca_pada' => now()]);

        return view('investor.messages', [
            'conversations' => $this->conversationsOf($user),
            'active' => $conversation->load('umkmProfile'),
            'messages' => $conversation->messages()->orderBy('message_id')->get(),
        ]);
    }

    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();

        $this->authorizeConversation($user, $conversation);

        $validated = $request->validate([
            'isi' => ['required', 'string', 'max:2000'],
        ]);

        $conversation->messages()->create([
            'sender_user_id' => $user->getKey(),
            'isi' => trim($validated['isi']),
            'waktu' => now(),
        ]);

        return redirect()->route('investor.messages.show', $conversation);
    }

    /**
     * Membuka percakapan dengan UMKM terverifikasi, atau membuatnya jika belum ada.
     */
    public function start(Request $request, UmkmProfile $umkm): RedirectResponse
    {
        abort_unless($umkm->status_verifikasi === 'verified', 404);

        $profile = $request->user()->investorProfile;

        if ($profile === null) {
            return redirect()->route('investor.kyc')->with('error', 'Lengkapi data KYC terlebih dahulu untuk mengirim pesan.');
        }

        $conversation = Conversation::query()->firstOrCreate([
            'investor_profile_id' => $profile->getKey(),
            'umkm_profile_id' => $umkm->getKey(),
        ]);

        return redirect()->route('investor.messages.show', $conversation);
    }

    /**
     * Percakapan milik investor, terbaru di atas, beserta jumlah pesan yang belum dibaca.
     *
     * @return Collection<int, Conversation>
     */
    private function conversationsOf(User $user): Collection
    {
        $profile = $user->investorProfile;

        if ($profile === null) {
            return new Collection;
        }

        return Conversation::query()
            ->where('investor_profile_id', $profile->getKey())
            ->with(['umkmProfile', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn (Builder $query) => $query
                ->whereNull('dibaca_pada')
                ->where('sender_user_id', '!=', $user->getKey())])
            ->get()
            ->sortByDesc(fn (Conversation $conversation) => $conversation->latestMessage?->message_id ?? 0)
            ->values();
    }

    private function authorizeConversation(User $user, Conversation $conversation): void
    {
        abort_unless($user->investorProfile?->getKey() === $conversation->investor_profile_id, 404);
    }
}
