<?php

namespace Webkul\Admin\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\User\Models\User;

class LeadApiController extends Controller
{
    public function __construct(protected LeadRepository $leadRepository) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $this->canReadLeads($user)) {
            abort(403, trans('admin::app.errors.unauthorized'));
        }

        $userIds = $this->authorizedUserIds($user);

        $leads = $this->leadRepository->scopeQuery(function ($model) use ($userIds) {
            $query = $model->newQuery();

            $query->select([
                'leads.id',
                'leads.title',
                'leads.status',
                'leads.lead_value',
                'leads.expected_close_date',
                'leads.closed_at',
                'leads.user_id',
                'leads.person_id',
                'leads.lead_pipeline_id',
                'leads.lead_pipeline_stage_id',
                'leads.created_at',
                'leads.updated_at',
            ]);

            if ($userIds !== null) {
                $query->whereIn('leads.user_id', $userIds);
            }

            return $query->orderByDesc('leads.id')->limit(100);
        })->get();

        return response()->json([
            'data' => $leads->map(fn ($lead) => [
                'id' => $lead->id,
                'title' => $lead->title,
                'status' => $lead->status,
                'lead_value' => $lead->lead_value,
                'expected_close_date' => $lead->expected_close_date,
                'closed_at' => $lead->closed_at,
                'user_id' => $lead->user_id,
                'person_id' => $lead->person_id,
                'lead_pipeline_id' => $lead->lead_pipeline_id,
                'lead_pipeline_stage_id' => $lead->lead_pipeline_stage_id,
                'created_at' => $lead->created_at,
                'updated_at' => $lead->updated_at,
            ])->values(),
        ]);
    }

    protected function canReadLeads(User $user): bool
    {
        $role = $user->role;

        if (! $role) {
            return false;
        }

        if ($role->permission_type === 'all') {
            return true;
        }

        $permissions = (array) ($role->permissions ?? []);

        return in_array('leads', $permissions, true);
    }

    protected function authorizedUserIds(User $user): ?array
    {
        if ($user->view_permission === 'global') {
            return null;
        }

        if ($user->view_permission === 'group') {
            $groupIds = $user->groups()->pluck('groups.id');

            return User::query()
                ->whereHas('groups', fn ($query) => $query->whereIn('groups.id', $groupIds))
                ->pluck('id')
                ->all();
        }

        return [$user->id];
    }
}
