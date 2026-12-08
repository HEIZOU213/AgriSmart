<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LatihModelChatbot;
use App\Models\ChatbotModelStatus;
use App\Models\ChatbotPelatihan;
use App\Services\ChatbotPelatihanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Menu "Latih Model": admin cukup menekan satu tombol setelah menambah/mengubah data chatbot. */
class ChatbotModelController extends Controller
{
    public function index(ChatbotPelatihanService $service)
    {
        ChatbotPelatihanService::tandaiKedaluwarsa();
        $status = ChatbotModelStatus::ambil();

        // Bila data sudah kembali persis seperti saat pelatihan terakhir (mis. tambah lalu hapus), tidak ada yang perlu dilatih.
        if ($status->perubahan > 0 && $status->sidik_terlatih && hash_equals($status->sidik_terlatih, $service->sidikData())) {
            $status->update(['perubahan' => 0]);
        }

        return view('admin.chatbot.latih-model', [
            'status' => $status,
            'berjalan' => ChatbotPelatihan::berjalan(),
            'aktif' => ChatbotPelatihan::where('aktif', true)->latest('id')->first(),
            'riwayat' => ChatbotPelatihan::latest('id')->limit(10)->get(),
        ]);
    }

    public function store(Request $request)
    {
        ChatbotPelatihanService::tandaiKedaluwarsa();

        $run = DB::transaction(function () use ($request) {
            if (ChatbotPelatihan::berjalan()) {
                return null;
            }

            return ChatbotPelatihan::create([
                'dipicu_oleh' => $request->user()->id,
                'status' => 'antre',
                'perubahan_saat_mulai' => ChatbotModelStatus::ambil()->perubahan,
            ]);
        });

        if (! $run) {
            return back()->withErrors(['latih' => 'Pelatihan sedang berjalan. Tunggu sampai selesai.']);
        }
        LatihModelChatbot::dispatch($run->id);

        return redirect()->route('admin.latih-model.index')
            ->with('success', 'Pelatihan masuk antrean dan diproses di latar belakang. Halaman ini diperbarui otomatis.');
    }
}
