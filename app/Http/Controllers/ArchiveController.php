<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Proker;
use App\Models\Term;
use App\Services\Ai\ProkerSummary;
use App\Support\PeriodReport;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;

/** Berkas: what earlier periods did, and the files kept for their prokers. HOD only. */
class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $terms = $this->terms();
        $term = $request->has('periode')
            ? $terms->firstWhere('id', (int) $request->query('periode'))
            : $terms->firstWhere('is_active', false) ?? $terms->first();
        abort_unless($term, 404);

        $report = PeriodReport::for($term);

        return view('archive.index', [
            'terms' => $terms,
            'term' => $term,
            'report' => $report,
            'documents' => Document::with(['proker', 'uploader'])->whereIn('proker_id', $report['prokers']->pluck('id'))->latest('id')->get(),
        ]);
    }

    public function summarise(int $term, ProkerSummary $ai)
    {
        abort_unless(filled(config('services.gemini.key')), 404);
        $term = $this->terms()->firstWhere('id', $term) ?? abort(404);

        try {
            return back()->with(['ai_summary' => $ai->summarisePeriod($term), 'ai_term' => $term->id]);
        } catch (RuntimeException $e) {
            return back()->with(['ai_error' => $e->getMessage(), 'ai_term' => $term->id]);
        }
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'proker_id' => ['required', 'integer', Rule::exists('prokers', 'id')->whereIn('term_id', $this->terms()->modelKeys())],
            'type' => ['required', Rule::in(array_keys(Document::TYPES))],
            'title' => ['required', 'string', 'max:150'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png'],
        ]);

        $path = $request->file('file')->store('documents', 'local');
        abort_unless($path, 500);

        Document::create([
            'proker_id' => $data['proker_id'],
            'type' => $data['type'],
            'title' => $data['title'],
            'path' => $path,
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Berkas tersimpan.');
    }

    public function download(Document $document)
    {
        $this->authorizeDocument($document);

        if (! Storage::disk('local')->exists($document->path)) {
            return redirect()->route('archive.index', ['periode' => $document->proker->term_id])
                ->withErrors('File ini tidak ada di server ini.');
        }

        // The title is free text, so only letters, digits and dashes reach the file name.
        $name = str($document->title)->slug()->value() ?: 'berkas';

        return Storage::disk('local')->download($document->path, $name.'.'.pathinfo($document->path, PATHINFO_EXTENSION));
    }

    public function destroy(Document $document)
    {
        $this->authorizeDocument($document);
        $document->delete();
        Storage::disk('local')->delete($document->path);

        return back()->with('success', 'Berkas dihapus.');
    }

    private function authorizeDocument(Document $document): void
    {
        abort_unless(Proker::whereKey($document->proker_id)->whereIn('term_id', $this->terms()->modelKeys())->exists(), 404);
    }

    /** The running period and the ones before it, newest first. Periods still to come have nothing to show. */
    private function terms(): Collection
    {
        $active = Term::where('is_active', true)->firstOrFail();

        return Term::where('organisation_id', $active->organisation_id)
            ->whereDate('starts_on', '<=', $active->starts_on)
            ->orderByDesc('starts_on')->orderByDesc('is_active')->get();
    }
}
