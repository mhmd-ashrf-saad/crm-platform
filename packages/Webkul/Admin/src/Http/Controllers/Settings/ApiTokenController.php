<?php

namespace Webkul\Admin\Http\Controllers\Settings;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Support\ApiAbilities;

class ApiTokenController extends Controller
{
    public function index(): View
    {
        $user = auth()->guard('user')->user();

        return view('admin::settings.api-tokens.index', [
            'tokens' => $user->tokens()->orderByDesc('id')->get(),
            'abilityLabels' => ApiAbilities::labels(),
        ]);
    }

    public function create(): View
    {
        return view('admin::settings.api-tokens.create', [
            'abilities' => ApiAbilities::labels(),
            'expiryOptions' => collect(ApiAbilities::expiryDays())
                ->mapWithKeys(fn (int $days) => [
                    $days => trans('admin::app.settings.api_tokens.create.days-'.$days),
                ])
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::in(ApiAbilities::names())],
            'expires_in_days' => ['nullable', 'integer', Rule::in(ApiAbilities::expiryDays())],
        ]);

        $expiresAt = empty($data['expires_in_days'])
            ? null
            : now()->addDays((int) $data['expires_in_days']);

        $token = auth()->guard('user')->user()->createToken(
            $data['name'],
            array_values(array_unique($data['abilities'])),
            $expiresAt
        );

        session()->flash('api_token_plain_text', $token->plainTextToken);
        session()->flash('success', trans('admin::app.settings.api_tokens.index.create-success'));

        return redirect()->route('admin.settings.api_tokens.index');
    }

    public function destroy(int $id): RedirectResponse
    {
        $token = auth()->guard('user')->user()->tokens()->whereKey($id)->firstOrFail();

        $token->delete();

        session()->flash('success', trans('admin::app.settings.api_tokens.index.revoke-success'));

        return redirect()->route('admin.settings.api_tokens.index');
    }
}
