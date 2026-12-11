<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        return view('account.index', ['user' => $request->user()]);
    }

    public function edit(Request $request)
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'email' => ['nullable', 'email', 'max:120', Rule::unique('users')->ignore($user->id)],
        ]);
        $user->update($data);

        return redirect()->route('account')->with('ok', __('app.saved'));
    }

    public function faq()
    {
        return view('account.faq', [
            'faqs' => Faq::active()->get(),
            'phone' => Setting::get('support_phone'),
            'whatsapp' => Setting::get('whatsapp'),
        ]);
    }

    public function terms()
    {
        $locale = app()->getLocale() === 'en' ? 'en' : 'ar';

        return view('account.terms', [
            'body' => (string) Setting::get('terms_'.$locale),
        ]);
    }
}
