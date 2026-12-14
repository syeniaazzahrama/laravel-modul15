<?php

namespace App\Http\Controllers;

use RealRashid\SweetAlert\Facades\Alert;
use App\Models\Employee;
use App\Models\Position;
use App\Exports\EmployeesExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $pageTitle = 'Employee List';

        return view('employee.index', compact('pageTitle'));
    }

    public function getData(Request $request)
    {
        $employees = Employee::with('position');

        if ($request->ajax()) {
            return datatables()->of($employees)
                ->addIndexColumn()
                ->addColumn('actions', function ($employee) {
                    return view('employee.actions', compact('employee'));
                })
                ->toJson();
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $pageTitle = 'Create Employee';
        $positions = Position::all();

        return view('employee.create', compact('pageTitle', 'positions'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $messages = [
            'required' => ':Attribute harus diisi.',
            'email' => 'Isi :attribute dengan format yang benar.',
            'numeric' => 'Isi :attribute dengan angka.',
            'mimes' => 'File :attribute harus berformat PDF.',
            'max' => 'Ukuran file :attribute maksimal 2 MB.',
        ];

        $validator = Validator::make($request->all(), [
            'firstName' => 'required',
            'lastName' => 'required',
            'email' => 'required|email',
            'age' => 'required|numeric',
            'cv' => 'nullable|file|mimes:pdf|max:2048',
        ], $messages);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $employee = new Employee;
        $employee->firstname = $request->firstName;
        $employee->lastname = $request->lastName;
        $employee->email = $request->email;
        $employee->age = $request->age;
        $employee->position_id = $request->position;

        // Simpan CV jika file diunggah
        if ($request->hasFile('cv')) {
            $file = $request->file('cv');

            $employee->original_filename = $file->getClientOriginalName();
            $employee->encrypted_filename = basename(
                $file->store('files', 'local')
            );
        }

        $employee->save();

        Alert::success(
            'Added Successfully',
            'Employee Data Added Successfully.'
        );

        return redirect()->route('employees.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $pageTitle = 'Employee Detail';
        $employee = Employee::findOrFail($id);

        return view('employee.show', compact('pageTitle', 'employee'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $pageTitle = 'Edit Employee';
        $positions = Position::all();
        $employee = Employee::findOrFail($id);

        return view('employee.edit', compact(
            'pageTitle',
            'positions',
            'employee'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $messages = [
            'required' => ':Attribute harus diisi.',
            'email' => 'Isi :attribute dengan format yang benar.',
            'numeric' => 'Isi :attribute dengan angka.',
            'mimes' => 'File :attribute harus berformat PDF.',
            'max' => 'Ukuran file :attribute maksimal 2 MB.',
        ];

        $validator = Validator::make($request->all(), [
            'firstName' => 'required',
            'lastName' => 'required',
            'email' => 'required|email',
            'age' => 'required|numeric',
            'cv' => 'nullable|file|mimes:pdf|max:2048',
        ], $messages);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $employee = Employee::findOrFail($id);

        $employee->firstname = $request->firstName;
        $employee->lastname = $request->lastName;
        $employee->email = $request->email;
        $employee->age = $request->age;
        $employee->position_id = $request->position;

        // Update CV jika ada file baru
        if ($request->hasFile('cv')) {
            $file = $request->file('cv');

            // Simpan CV baru
            $newFilename = basename(
                $file->store('files', 'local')
            );

            // Hapus CV lama
            if ($employee->encrypted_filename != null) {
                Storage::disk('local')->delete(
                    'files/' . $employee->encrypted_filename
                );
            }

            $employee->original_filename = $file->getClientOriginalName();
            $employee->encrypted_filename = $newFilename;
        }

        $employee->save();

        Alert::success(
            'Changed Successfully',
            'Employee Data Changed Successfully.'
        );

        return redirect()->route('employees.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $employee = Employee::findOrFail($id);

        // Hapus file CV dari storage jika tersedia
        if ($employee->encrypted_filename != null) {
            Storage::disk('local')->delete(
                'files/' . $employee->encrypted_filename
            );
        }

        // Hapus data karyawan dari database
        $employee->delete();

        Alert::success(
            'Deleted Successfully',
            'Employee Data Deleted Successfully.'
        );

        return redirect()->route('employees.index');
    }

    /**
     * Download employee CV.
     */
    public function downloadFile(int $employeeId)
    {
        $employee = Employee::findOrFail($employeeId);

        if ($employee->encrypted_filename == null) {
            abort(404);
        }

        $encryptedFilename = 'files/' . $employee->encrypted_filename;

        $downloadFilename = Str::lower(
            $employee->firstname . '_' .
                $employee->lastname . '_cv.pdf'
        );

        if (Storage::disk('local')->exists($encryptedFilename)) {
            return Storage::disk('local')->download(
                $encryptedFilename,
                $downloadFilename
            );
        }

        abort(404);
    }

    /**
     * Export employee data to Excel.
     */
    public function exportExcel()
    {
        return Excel::download(new EmployeesExport, 'employees.xlsx');
    }

    public function exportPdf()
    {
        $employees = Employee::all();

        $pdf = Pdf::loadView('employee.export_pdf', compact('employees'));

        return $pdf->download('employees.pdf');
    }
}
