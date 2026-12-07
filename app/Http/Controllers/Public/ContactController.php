<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use App\Models\ContactMessage;
use App\Models\Department;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index()
    {
        return view('public.contact.index', ['departments' => Department::query()->where('is_published', true)->orderBy('sort_order')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:20', 'max:3000'],
            'website' => ['nullable', 'string', 'max:0'], // honeypot
        ]);

        unset($data['website']);

        $message = ContactMessage::create($data + ['ip_address' => $request->ip(), 'status' => 'new']);

        app(\App\Services\NotificationService::class)->push(
            app(\App\Services\NotificationService::class)->usersWithPermission('content.contact'),
            'Pesan baru dari ' . $message->name,
            $message->subject,
            route('admin.contacts.show', $message)
        );

        return back()->with('success', 'Terima kasih, pesan Anda sudah terkirim ke pengurus.');
    }

    public function aspirationForm()
    {
        return view('public.contact.aspiration', [
            'departments' => Department::query()->where('is_published', true)->orderBy('sort_order')->get(),
        ]);
    }

    /**
     * Aspirasi bisa dikirim anonim: saat itu identitas (nama/email/IP) sengaja tidak disimpan.
     */
    public function aspirationStore(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', 'in:aspirasi,kritik,saran,pengaduan'],
            'title' => ['required', 'string', 'max:150'],
            'content' => ['required', 'string', 'min:20', 'max:3000'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'is_anonymous' => ['nullable', 'boolean'],
            'name' => ['required_unless:is_anonymous,1', 'nullable', 'string', 'max:120'],
            'email' => ['required_unless:is_anonymous,1', 'nullable', 'email', 'max:150'],
            'website' => ['nullable', 'string', 'max:0'],
        ]);

        $anonymous = (bool) $request->boolean('is_anonymous');

        Aspiration::create([
            'category' => $data['category'],
            'title' => $data['title'],
            'content' => $data['content'],
            'department_id' => $data['department_id'] ?? null,
            'is_anonymous' => $anonymous,
            'name' => $anonymous ? null : $data['name'],
            'email' => $anonymous ? null : $data['email'],
            'ip_address' => $anonymous ? null : $request->ip(),
            'status' => 'new',
        ]);

        app(\App\Services\NotificationService::class)->push(
            app(\App\Services\NotificationService::class)->usersWithPermission('aspirations.view'),
            'Aspirasi baru diterima',
            $data['title'],
            route('admin.aspirations.index')
        );

        return back()->with('success', $anonymous
            ? 'Aspirasi Anda terkirim tanpa identitas. Terima kasih atas masukannya.'
            : 'Terima kasih, aspirasi Anda sudah kami terima.');
    }
}
