<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class VehicleDocumentController extends Controller
{
    public function index(Request $request, Vehicle $vehicle)
    {
        $this->authorize(Permissions::VIEW_VEHICLE);

        $documents = VehicleDocument::query()
            ->where('vehicle_id', $vehicle->id)
            ->with('uploader:id,name')
            ->latest('id')
            ->get()
            ->map(fn (VehicleDocument $doc) => [
                'id' => $doc->id,
                'document_type' => $doc->document_type,
                'title' => $doc->title,
                'document_number' => $doc->document_number,
                'status' => $doc->status,
                'issued_at' => $doc->issued_at?->format('Y-m-d'),
                'expires_at' => $doc->expires_at?->format('Y-m-d'),
                'handed_over_at' => $doc->handed_over_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'has_file' => (bool) $doc->file_path,
                'notes' => $doc->notes,
                'uploaded_by' => $doc->uploader?->name,
            ]);

        return Inertia::render('Vehicles/Documents', [
            'vehicle' => [
                'id' => $vehicle->id,
                'title' => $vehicle->title,
                'registration_number' => $vehicle->registration_number,
                'chassis_number' => $vehicle->chassis_number,
                'engine_number' => $vehicle->engine_number,
                'status' => $vehicle->status,
            ],
            'documents' => $documents,
            'documentTypes' => VehicleDocument::DOCUMENT_TYPES,
            'statuses' => VehicleDocument::STATUSES,
        ]);
    }

    public function store(Request $request, Vehicle $vehicle)
    {
        $this->authorize(Permissions::EDIT_VEHICLE);

        $data = $request->validate([
            'document_type' => ['required', Rule::in(VehicleDocument::DOCUMENT_TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'document_number' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(VehicleDocument::STATUSES)],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $path = $request->hasFile('file')
            ? $request->file('file')->store('vehicle-documents', 'local')
            : null;

        VehicleDocument::create([
            'vehicle_id' => $vehicle->id,
            'document_type' => $data['document_type'],
            'title' => $data['title'],
            'document_number' => $data['document_number'] ?? null,
            'status' => $data['status'],
            'issued_at' => $data['issued_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'handed_over_at' => $data['status'] === 'handed_over' ? now() : null,
            'file_path' => $path,
            'notes' => $data['notes'] ?? null,
            'uploaded_by' => $request->user()->id,
        ]);

        return redirect()->route('vehicles.documents.index', $vehicle)->with('success', 'Vehicle document saved.');
    }

    public function download(Vehicle $vehicle, VehicleDocument $document)
    {
        $this->authorize(Permissions::VIEW_VEHICLE);
        abort_unless((int) $document->vehicle_id === (int) $vehicle->id, 404);
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path);
    }

    public function destroy(Vehicle $vehicle, VehicleDocument $document)
    {
        $this->authorize(Permissions::EDIT_VEHICLE);
        abort_unless((int) $document->vehicle_id === (int) $vehicle->id, 404);

        if ($document->file_path) {
            Storage::disk('local')->delete($document->file_path);
        }
        $document->delete();

        return redirect()->route('vehicles.documents.index', $vehicle)->with('danger', 'Vehicle document deleted.');
    }
}
