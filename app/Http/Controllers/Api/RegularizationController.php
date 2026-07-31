<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Regularization\ApplyRegularizationRequest;
use App\Models\Regularization;
use App\Notifications\RegularizationStatusNotification;
use App\Services\RegularizationService;
use Illuminate\Http\Request;

class RegularizationController extends Controller
{
    public function __construct(private RegularizationService $service)
    {
    }

    /**
     * POST /api/regularizations - Employee submits a missed attendance correction.
     */
    public function store(ApplyRegularizationRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('attachments', 'public');
        }

        $regularization = $this->service->apply($request->user(), $data);

        return $this->success('Regularization request submitted.', $regularization, 201);
    }

    /**
     * GET /api/regularizations - Employee: own requests.
     */
    public function index(Request $request)
    {
        $query = Regularization::where('user_id', $request->user()->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $this->success('OK', $query->latest()->paginate($request->get('per_page', 20)));
    }

    /**
     * GET /api/manager/regularizations - Manager/Admin: pending requests for team.
     */
    public function pendingForReview(Request $request)
    {
        $user = $request->user();
        $query = Regularization::with('user:id,name,employee_id')->where('status', 'pending');

        if ($user->isManager()) {
            $teamIds = $user->subordinates()->pluck('id');
            $query->whereIn('user_id', $teamIds);
        }

        return $this->success('OK', $query->latest()->paginate($request->get('per_page', 20)));
    }

    /**
     * PATCH /api/regularizations/{regularization}/review
     */
    public function review(Request $request, Regularization $regularization)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $regularization = $this->service->review($regularization, $request->user(), $request->action, $request->remarks);
        $regularization->user->notify(new RegularizationStatusNotification($regularization));

        return $this->success('Regularization request '.$request->action.'d.', $regularization);
    }
}
