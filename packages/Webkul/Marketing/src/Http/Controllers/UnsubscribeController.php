<?php

namespace Webkul\Marketing\Http\Controllers;

use Illuminate\Routing\Controller;
use Webkul\Marketing\Models\MarketingSuppression;
use Webkul\Marketing\Support\UnsubscribeToken;

class UnsubscribeController extends Controller
{
    public function confirm(string $token)
    {
        if (UnsubscribeToken::verify($token) === null) {
            abort(403);
        }

        $action = e(url()->current());

        return response(
            '<!doctype html><html><head><meta charset="utf-8"><title>Unsubscribe</title></head><body>'
            .'<p>Confirm that you want to stop receiving marketing email from us.</p>'
            .'<form method="post" action="'.$action.'">'.csrf_field()
            .'<button type="submit">Unsubscribe</button></form></body></html>'
        );
    }

    public function store(string $token)
    {
        $email = UnsubscribeToken::verify($token);

        if ($email === null) {
            abort(403);
        }

        MarketingSuppression::query()->insertOrIgnore([
            'email' => $email,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response('You have been unsubscribed.', 200);
    }
}
