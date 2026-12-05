<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class EmployeeController extends Controller
{
    public function index()
    {
        $pageTitle = 'Employee List';

        // ELOQUENT
        $employees = Employee::with('position')->get();

        return view('employee.index', [
            'pageTitle' => $pageTitle,
            'employees' => $employees
        ]);
    }

    public function create()
    {
        $pageTitle = 'Create Employee';

        // ELOQUENT
        $positions = Position::all();

        return view('employee.create',
            compact('pageTitle', 'positions')
        );
    }

    public function store(Request $request)
    {
        $messages = [
            'required' => ':Attribute harus diisi.',
            'email' => 'Isi :attribute dengan format yang benar',
            'numeric' => 'Isi :attribute dengan angka',
            'mimes' => 'File CV harus berformat PDF.',
            'max' => 'Ukuran file CV maksimal 2 MB.'
        ];

        $validator = Validator::make($request->all(), [
            'firstName' => 'required',
            'lastName' => 'required',
            'email' => 'required|email',
            'age' => 'required|numeric',
            'position' => 'required|exists:positions,id',
            'cv' => 'nullable|file|mimes:pdf|max:2048',
        ], $messages);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // ELOQUENT
        $employee = new Employee;
        $employee->firstname = $request->firstName;
        $employee->lastname = $request->lastName;
        $employee->email = $request->email;
        $employee->age = $request->age;
        $employee->position_id = $request->position;

        // UPLOAD CV
        if ($request->hasFile('cv')) {
            $path = $request->file('cv')->store('cv', 'local');

            if ($path === false) {
                return back()->withErrors([
                    'cv' => 'File CV gagal diunggah.'
                ])->withInput();
            }

            $employee->cv = $path;
        }

        $employee->save();

        return redirect()->route('employees.index');
    }

    public function show(string $id)
    {
        $pageTitle = 'Employee Detail';

        // ELOQUENT
        $employee = Employee::findOrFail($id);

        return view('employee.show',
            compact('pageTitle', 'employee')
        );
    }

    public function edit(string $id)
    {
        $pageTitle = 'Edit Employee';

        // ELOQUENT
        $positions = Position::all();
        $employee = Employee::findOrFail($id);

        return view('employee.edit',
            compact('pageTitle', 'positions', 'employee')
        );
    }

    public function update(Request $request, string $id)
    {
        $messages = [
            'required' => ':Attribute harus diisi.',
            'email' => 'Isi :attribute dengan format yang benar',
            'numeric' => 'Isi :attribute dengan angka',
            'mimes' => 'File CV harus berformat PDF.',
            'max' => 'Ukuran file CV maksimal 2 MB.'
        ];

        $validator = Validator::make($request->all(), [
            'firstName' => 'required',
            'lastName' => 'required',
            'email' => 'required|email',
            'age' => 'required|numeric',
            'position' => 'required|exists:positions,id',
            'cv' => 'nullable|file|mimes:pdf|max:2048',
        ], $messages);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // ELOQUENT
        $employee = Employee::findOrFail($id);
        $employee->firstname = $request->firstName;
        $employee->lastname = $request->lastName;
        $employee->email = $request->email;
        $employee->age = $request->age;
        $employee->position_id = $request->position;

        $oldCv = $employee->cv;

        // UPDATE CV
        if ($request->hasFile('cv')) {
            $path = $request->file('cv')->store('cv', 'local');

            if ($path === false) {
                return back()->withErrors([
                    'cv' => 'File CV gagal diunggah.'
                ])->withInput();
            }

            $employee->cv = $path;
        }

        $employee->save();

        // DELETE OLD CV
        if ($request->hasFile('cv') && $oldCv) {
            Storage::disk('local')->delete($oldCv);
        }

        return redirect()->route('employees.index');
    }

    public function destroy(string $id)
    {
        // ELOQUENT
        $employee = Employee::findOrFail($id);

        $cv = $employee->cv;

        $employee->delete();

        // DELETE CV
        if ($cv) {
            Storage::disk('local')->delete($cv);
        }

        return redirect()->route('employees.index');
    }

    public function downloadCv(string $id)
    {
        $employee = Employee::findOrFail($id);

        if (!$employee->cv ||
            !Storage::disk('local')->exists($employee->cv)) {
            abort(404);
        }

        return Storage::disk('local')->download($employee->cv);
    }
}
