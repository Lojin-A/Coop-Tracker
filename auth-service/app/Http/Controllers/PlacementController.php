<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Placement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PlacementController extends Controller
{
    // List placements, filtered by the logged-in user's role (core of RBAC)
    public function index()
    {
        $user = auth()->user();
        $query = Placement::with(['student', 'supervisor', 'company']);

        if ($user->role === 'supervisor') {
            $query->where('supervisor_id', $user->id);
        }

        if ($user->role === 'student') {
            $query->where('student_id', $user->id);
        }

        return view('placements.index', ['placements' => $query->get()]);
    }

    // Show the empty form; the dropdowns need students, supervisors and companies
    public function create()
    {
        return view('placements.create', $this->formLists());
    }

    // Validate and save a new placement
    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id'     => ['required', Rule::exists('users', 'id')->where('role', 'student'), 'unique:placements,student_id'],
            'supervisor_id'  => ['required', Rule::exists('users', 'id')->where('role', 'supervisor')],
            'company_id'     => ['required', 'exists:companies,id', $this->companyHasSeat()],
            'start_date'     => 'required|date|after_or_equal:today',   // no start date in the past
            'required_weeks' => 'required|integer|min:1',
            'status'         => 'required|in:active,on_hold',            // a new placement is active or on hold
        ], [
            'start_date.after_or_equal' => __('messages.start_date_past'),
        ]);

        $data['end_date'] = $this->calculateEndDate($data);

        Placement::create($data);

        return redirect('/placements')->with('success', 'messages.placement_created');
    }

    // Show one placement; the policy blocks users from viewing other people's records
    public function show(Placement $placement)
    {
        Gate::authorize('view', $placement);

        $placement->load(['student', 'supervisor', 'company']);

        return view('placements.show', ['placement' => $placement]);
    }

    // Show the edit form filled with the placement's data
    public function edit(Placement $placement)
    {
        return view('placements.edit', array_merge(['placement' => $placement], $this->formLists($placement)));
    }

    // Validate and update; a student may keep their own placement but not take another's
    public function update(Request $request, Placement $placement)
    {
        $data = $request->validate([
            'student_id'     => ['required', Rule::exists('users', 'id')->where('role', 'student'), Rule::unique('placements', 'student_id')->ignore($placement->id)],
            'supervisor_id'  => ['required', Rule::exists('users', 'id')->where('role', 'supervisor')],
            'company_id'     => ['required', 'exists:companies,id', $this->companyHasSeat($placement)],
            'start_date'     => 'required|date',
            'required_weeks' => 'required|integer|min:1',
            'status'         => 'required|in:active,on_hold,completed,cancelled',
        ]);

        $data['end_date'] = $this->calculateEndDate($data);

        $placement->update($data);

        return redirect('/placements')->with('success', 'messages.placement_updated');
    }

    // Delete a placement
    public function destroy(Placement $placement)
    {
        $placement->delete();

        return redirect('/placements')->with('success', 'messages.placement_deleted');
    }

    // End date is calculated by the system, not typed by the user: start_date + required_weeks
    private function calculateEndDate(array $data): string
    {
        return Carbon::parse($data['start_date'])
            ->addWeeks((int) $data['required_weeks'])
            ->toDateString();
    }

    // Validation rule: the chosen company must still have a free seat.
    // Cancelled placements do not take a seat. When editing, the check only runs
    // if the company was changed, so editing other fields of a placement still works.
    private function companyHasSeat(?Placement $current = null): \Closure
    {
        return function ($attribute, $value, $fail) use ($current) {
            if ($current && (int) $value === (int) $current->company_id) {
                return;
            }

            $company = Company::find($value);
            if (! $company) {
                return; // the exists rule already reports this
            }

            $taken = Placement::where('company_id', $company->id)
                ->where('status', '!=', 'cancelled')
                ->count();

            if ($taken >= $company->seats) {
                $fail(__('messages.company_full'));
            }
        };
    }

    // Data needed by the create and edit dropdowns.
    // Students: only those without a placement (when editing, also the placement's own student)
    private function formLists(?Placement $current = null): array
    {
        $students = User::where('role', 'student')
            ->where(function ($q) use ($current) {
                $q->whereDoesntHave('placement');
                if ($current) {
                    $q->orWhere('id', $current->student_id);
                }
            })
            ->orderBy('name')
            ->get();

        return [
            'students'    => $students,
            'supervisors' => User::where('role', 'supervisor')->get(),
            'companies'   => Company::all(),
        ];
    }
}