<?php
namespace App\Http\Controllers;

use App\Models\Patient;
use App\Services\PatientDocumentService;
use Illuminate\Http\Request;

class PatientDocumentController extends Controller
{
    public function __construct(private PatientDocumentService $documents) {}

    public function index(Request $request, Patient $patient)
    {
        return response()->json($this->documents->history($patient, $request->user()))
            ->header('Cache-Control','no-store, private');
    }

    public function store(Request $request, Patient $patient)
    {
        $data = $request->validate([
            'classification'=>'required|string|in:administrative,clinical',
            'title'=>'required|string|max:180', 'category'=>'required|string|max:80',
            'description'=>'nullable|string|max:2000', 'document_date'=>'nullable|date_format:Y-m-d',
            'file'=>'required|file|max:10240',
        ]);
        $this->documents->attach($patient, $request->user(), $data, $request->file('file'));
        return response()->json(['message'=>'Documento anexado.'],201)
            ->header('Cache-Control','no-store, private');
    }

    public function show(Request $request, Patient $patient, string $document)
    {
        return $this->documents->preview($patient, $request->user(), (int)$document);
    }
}
