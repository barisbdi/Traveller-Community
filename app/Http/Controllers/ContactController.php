<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** İletişim formu ve yöneticinin gelen mesajları. Yönetim rotaları `can:admin` ile korunur. */
class ContactController extends Controller
{
    private const LIMIT = 100;

    public function create(): View
    {
        return view('contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ], [], ['message' => 'mesaj']);

        // Sayfada görünmeyen alanı yalnızca otomatik doldurucular doldurur; fark ettirmeden atılır.
        if (! $request->filled('website')) {
            ContactMessage::create($data);
        }

        return redirect()->route('contact')->with('sent', true);
    }

    public function index(): View
    {
        $messages = ContactMessage::query()->latest('id')->limit(self::LIMIT)->get();
        ContactMessage::query()->whereKey($messages->modelKeys())->whereNull('read_at')->update(['read_at' => now()]);

        return view('messages', ['messages' => $messages]);
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return redirect()->route('messages.index');
    }
}
