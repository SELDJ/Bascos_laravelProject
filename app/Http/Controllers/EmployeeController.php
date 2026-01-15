<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $query = Employee::with('department');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%");
            });
        }

        // Filter by department
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $employees = $query->latest()->paginate(8)->withQueryString();

        $departments = Department::orderBy('name')->get();

        $stats = [
            'totalEmployees' => Employee::count(),
            'activeDepartments' => Department::count(),
            'avgSalary' => number_format((float) Employee::avg('salary'), 2),
        ];

        $recentHires = Employee::whereNotNull('hire_date')
            ->orderByDesc('hire_date')
            ->limit(3)
            ->get();

        return view('dashboard', [
            'employees' => $employees,
            'departments' => $departments,
            'stats' => $stats,
            'recentHires' => $recentHires,
            'search' => $request->search,
            'selectedDepartment' => $request->department_id,
        ]);
    }

    public function trash(Request $request): View
    {
        $query = Employee::onlyTrashed()->with('department');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%");
            });
        }

        // Filter by department
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $employees = $query->latest('deleted_at')->paginate(8)->withQueryString();

        $departments = Department::orderBy('name')->get();

        return view('trash', [
            'employees' => $employees,
            'departments' => $departments,
            'search' => $request->search,
            'selectedDepartment' => $request->department_id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request, null, 'createEmployee');

        // Handle photo upload
        if ($request->hasFile('photo')) {
            $data['photo'] = $this->uploadPhoto($request->file('photo'));
        }

        Employee::create($data);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Employee added successfully.');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validatedData($request, $employee->id, "updateEmployee{$employee->id}");

        // Handle photo upload
        if ($request->hasFile('photo')) {
            // Delete old photo if exists
            if ($employee->photo) {
                Storage::disk('public')->delete($employee->photo);
            }
            $data['photo'] = $this->uploadPhoto($request->file('photo'));
        }

        $employee->update($data);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Employee updated successfully.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete(); // Soft delete

        return redirect()
            ->route('dashboard')
            ->with('status', 'Employee moved to trash.');
    }

    public function restore(int $id): RedirectResponse
    {
        $employee = Employee::onlyTrashed()->findOrFail($id);
        $employee->restore();

        return redirect()
            ->route('trash.index')
            ->with('status', 'Employee restored successfully.');
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $employee = Employee::onlyTrashed()->findOrFail($id);

        // Delete photo if exists
        if ($employee->photo) {
            Storage::disk('public')->delete($employee->photo);
        }

        $employee->forceDelete();

        return redirect()
            ->route('trash.index')
            ->with('status', 'Employee permanently deleted.');
    }

    public function exportPdf(Request $request)
    {
        $query = Employee::with('department');

        // Apply same filters as index
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $employees = $query->latest()->get();

        $pdf = Pdf::loadView('pdf.employees', [
            'employees' => $employees,
            'search' => $request->search,
            'department' => $request->filled('department_id') 
                ? Department::find($request->department_id)?->name 
                : null,
        ]);

        $filename = 'employees_' . now()->format('Y-m-d_His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedData(
        Request $request,
        ?int $employeeId = null,
        ?string $errorBag = null
    ): array {
        $rules = [
            'department_id' => ['nullable', 'exists:departments,id'],
            'employee_code' => [
                'required',
                'max:50',
                Rule::unique('employees', 'employee_code')->ignore($employeeId),
            ],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                Rule::unique('employees', 'email')->ignore($employeeId),
            ],
            'job_title' => ['required', 'string', 'max:150'],
            'employment_type' => ['required', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:30'],
            'hire_date' => ['nullable', 'date'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
        ];

        return $errorBag
            ? $request->validateWithBag($errorBag, $rules)
            : $request->validate($rules);
    }

    protected function uploadPhoto($file): string
    {
        $path = $file->store('employees/photos', 'public');
        return $path;
    }
}
