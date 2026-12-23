<?php

namespace Webkul\Admin\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Webkul\Admin\Policies\RecordAccessPolicy;
use Webkul\User\Models\User;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    public function redirectToLogin()
    {
        return redirect()->route('admin.session.create');
    }

    protected function preventUnauthorizedAccess($ownerIds)
    {
        app(RecordAccessPolicy::class)->authorize($this->recordAccessUser(), $ownerIds);
    }

    protected function filterAuthorizedRecords($records, ?callable $ownerIdsResolver = null)
    {
        return app(RecordAccessPolicy::class)->filter($this->recordAccessUser(), $records, $ownerIdsResolver);
    }

    protected function recordAccessUser(): ?User
    {
        return auth()->guard('user')->user();
    }
}
