<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLocaleRequest;
use App\Support\LocalizedUrl;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(UpdateLocaleRequest $request): RedirectResponse
    {
        $request->session()->put('locale', $request->validated('locale'));

        return redirect()->to(LocalizedUrl::to($request->validated('return_to'), $request->validated('locale')));
    }
}
