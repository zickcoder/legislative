<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $query = Document::query()->with('user')->latest();

        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }
        if ($request->filled('document_type')) {
            $query->where('document_type', $request->document_type);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                  ->orWhere('reference_number', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        $documents = $query->paginate(20)->withQueryString();
        $years = ['2023', '2024', '2025'];
        $documentTypes = [
            'ordinance'        => 'Ordinance',
            'resolution'       => 'Resolution',
            'committee_report' => 'Committee Report',
            'minutes'          => 'Minutes',
            'other'            => 'Other',
        ];

        return view('documents.index', compact('documents', 'years', 'documentTypes'));
    }

    public function create()
    {
        $years = ['2023', '2024', '2025'];
        $documentTypes = [
            'ordinance'        => 'Ordinance',
            'resolution'       => 'Resolution',
            'committee_report' => 'Committee Report',
            'minutes'          => 'Minutes',
            'other'            => 'Other',
        ];

        return view('documents.create', compact('years', 'documentTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'document_type'    => 'required|in:ordinance,resolution,committee_report,minutes,other',
            'year'             => 'required|in:2023,2024,2025',
            'description'      => 'nullable|string|max:2000',
            'reference_number' => 'nullable|string|max:100',
            'file'             => 'required|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt|max:25600',
        ]);

        $file = $request->file('file');
        $fileName = $file->getClientOriginalName();
        $filePath = $file->store('documents/' . $validated['year'], 'local');
        $fileSize = $this->formatFileSize($file->getSize());

        $doc = Document::create([
            'user_id'          => Auth::id(),
            'title'            => $validated['title'],
            'document_type'    => $validated['document_type'],
            'year'             => $validated['year'],
            'description'      => $validated['description'] ?? null,
            'reference_number' => $validated['reference_number'] ?? null,
            'file_path'        => $filePath,
            'file_name'        => $fileName,
            'file_size'        => $fileSize,
            'status'           => 'active',
        ]);

        AuditLogger::log('document.uploaded', 'Documents', "Uploaded document ({$doc->year}): {$doc->title}", $doc);

        return redirect()->route('documents.index')
            ->with('success', 'Document uploaded successfully to the archive.');
    }

    public function download(Document $document)
    {
        $disk = Storage::disk('local')->exists($document->file_path)
            ? 'local'
            : (Storage::disk('public')->exists($document->file_path) ? 'public' : null);

        if (!$disk) {
            return back()->with('error', 'File not found in storage.');
        }

        AuditLogger::log('document.downloaded', 'Documents', "Downloaded document: {$document->title}", $document);

        return Storage::disk($disk)->download($document->file_path, $document->file_name);
    }

    public function destroy(Document $document)
    {
        AuditLogger::log('document.deleted', 'Documents', "Deleted document: {$document->title}", $document);

        if (Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        } elseif (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();

        return redirect()->route('documents.index')
            ->with('success', 'Document deleted successfully.');
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }
}

