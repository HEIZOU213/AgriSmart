<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotifikasiWebController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $this->syncForRole($user);

        $query = Notifikasi::where('user_id', $user->id)->latest('id');
        if ($request->filled('filter') && $request->filter === 'unread') {
            $query->where('is_read', false);
        }

        $notifikasi = $query->paginate(20)->withQueryString();
        $unreadCount = Notifikasi::where('user_id', $user->id)->where('is_read', false)->count();

        return view('notifikasi.index', compact('notifikasi', 'unreadCount', 'user'));
    }

    public function feed(): JsonResponse
    {
        $user = Auth::user();
        $this->syncForRole($user);

        $items = Notifikasi::where('user_id', $user->id)
            ->latest('id')
            ->take(8)
            ->get()
            ->map(fn (Notifikasi $n) => [
                'id'         => $n->id,
                'judul'      => $n->judul,
                'pesan'      => $n->pesan,
                'type'       => $n->type,
                'url'        => $n->url,
                'is_read'    => (bool) $n->is_read,
                'created_at' => $n->created_at?->diffForHumans(),
            ]);

        $unreadCount = Notifikasi::where('user_id', $user->id)->where('is_read', false)->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'items'        => $items,
        ]);
    }

    public function markRead(Notifikasi $notifikasi, Request $request)
    {
        abort_if($notifikasi->user_id !== Auth::id(), 403);
        $notifikasi->update(['is_read' => true]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        if ($notifikasi->url) {
            return redirect($notifikasi->url);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request)
    {
        Notifikasi::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    private function syncForRole($user): void
    {
        if (!$user) {
            return;
        }

        if ($user->role === 'pekebun') {
            NotificationService::syncFarmerScheduleReminders($user->id);
        } elseif ($user->role === 'admin') {
            NotificationService::syncAdminSecurityNotifications();
        }
    }
}
