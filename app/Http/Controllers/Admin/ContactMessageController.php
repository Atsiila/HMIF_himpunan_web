<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Inbox of the public contact form (Pesan Masuk).
 *
 * contact_messages: name, email, phone, subject, message, status
 * (new/read/replied/archived), reply_body, replied_by, replied_at, ip_address.
 *
 * This module only ever touches `contact_messages`. Aspirations (including
 * anonymous ones) live in the separate Aspirasi module and are never mixed in here.
 */
class ContactMessageController extends Controller
{
    public const STATUSES = [
        'new' => 'Baru',
        'read' => 'Dibaca',
        'replied' => 'Dibalas',
        'archived' => 'Diarsipkan',
    ];

    public function index(Request $request): View
    {
        $query = ContactMessage::query()->latest('created_at');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%"));
        }

        return view('admin.contacts.index', [
            'messages' => $query->paginate(10)->withQueryString(),
            'statuses' => self::STATUSES,
            'counts' => DB::table('contact_messages')
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all(),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        if ($message->status === 'new') {
            $message->update(['status' => 'read']);
            $message->refresh();
        }

        $message->load('replier:id,name');

        return view('admin.contacts.show', ['message' => $message]);
    }

    public function reply(Request $request, ContactMessage $message): RedirectResponse
    {
        $validated = $request->validate([
            'reply_body' => ['required', 'string', 'max:5000'],
            'status' => ['nullable', Rule::in(['replied', 'archived'])],
            'archive' => ['nullable', 'boolean'],
        ]);

        $message->update([
            'reply_body' => $validated['reply_body'],
            'status' => ($validated['status'] ?? null) === 'archived' || $request->boolean('archive') ? 'archived' : 'replied',
            'replied_by' => $request->user()->getKey(),
            'replied_at' => now(),
        ]);

        audit('update', 'Membalas pesan masuk: ' . $message->subject, $message);

        return back()->with('success', 'Balasan tersimpan dan pesan ditandai sudah dibalas.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        audit('delete', 'Menghapus pesan masuk: ' . $message->subject, $message);

        return redirect()->route('admin.contacts.index')->with('success', 'Pesan dihapus.');
    }
}
