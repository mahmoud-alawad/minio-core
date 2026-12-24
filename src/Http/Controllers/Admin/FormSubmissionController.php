<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Minio\Http\Controllers\Controller;
use Minio\Models\Form;
use Minio\Models\FormSubmission;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FormSubmissionController extends Controller
{
    public function index(Request $request, Form $form): JsonResponse
    {
        $items = $form->submissions()
            ->with('form')
            ->paginate((int) config('cms.pagination.per_page', 15))
            ->withQueryString();

        return response()->json([
            'title' => __('forms.submissions.title'),
            'form' => ['id' => $form->getKey(), 'title' => $form->title],
            'definitions' => $this->definitions($form),
            'rows' => $items->map(fn (FormSubmission $submission) => $this->present($submission))->all(),
            'meta' => [
                'page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
            'abilities' => ['delete' => (bool) $request->user()?->hasPermission('forms.delete')],
        ]);
    }

    public function show(Request $request, Form $form, FormSubmission $submission): JsonResponse
    {
        abort_unless($submission->form_id === $form->id, 404);

        return response()->json([
            'title' => __('forms.submissions.show'),
            'form' => ['id' => $form->getKey(), 'title' => $form->title],
            'definitions' => $this->definitions($form),
            'submission' => $this->present($submission) + ['user_agent' => $submission->user_agent],
            'abilities' => ['delete' => (bool) $request->user()?->hasPermission('forms.delete')],
        ]);
    }

    /**
     * Serves a file uploaded through a public form. Only paths stored for one
     * of the form's "file" fields, inside the upload directory, are served.
     */
    public function download(Form $form, FormSubmission $submission, string $field): StreamedResponse
    {
        abort_unless($submission->form_id === $form->id, 404);
        abort_unless($form->fieldRows->where('type', 'file')->contains('name', $field), 404);

        $path = $submission->data[$field] ?? null;

        abort_unless(is_string($path) && str_starts_with($path, 'forms/') && ! str_contains($path, '..'), 404);

        $disk = Storage::disk(form_upload_disk());

        abort_unless($disk->exists($path), 404);

        return $disk->download($path);
    }

    public function destroy(Request $request, Form $form, FormSubmission $submission): RedirectResponse|JsonResponse
    {
        abort_unless($submission->form_id === $form->id, 404);

        $submission->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => __('forms.submissions.deleted')]);
        }

        return redirect()
            ->route('admin.forms.submissions.index', $form)
            ->with('success', __('forms.submissions.deleted'));
    }

    public function bulkDestroy(Request $request, Form $form): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $form->submissions()
            ->whereIn('id', $validated['ids'])
            ->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => __('forms.submissions.bulk_deleted')]);
        }

        return redirect()
            ->route('admin.forms.submissions.index', $form)
            ->with('success', __('forms.submissions.bulk_deleted'));
    }

    /**
     * CSV export with a UTF-8 BOM so Excel opens it correctly.
     */
    public function export(Form $form): StreamedResponse
    {
        $fields = $form->fieldRows;

        return response()->streamDownload(function () use ($form, $fields) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $fields->pluck('name')->all());

            $form->submissions()->chunk(100, function ($chunk) use ($out, $fields) {
                foreach ($chunk as $submission) {
                    fputcsv($out, $fields->map(function ($field) use ($submission) {
                        return $submission->data[$field->name] ?? '';
                    })->all());
                }
            });

            fclose($out);
        }, 'submissions-'.$form->key.'.csv');
    }

    /**
     * @return array<int, array{name: string, label: string, type: string}>
     */
    private function definitions(Form $form): array
    {
        return $form->fieldRows
            ->map(fn ($field) => ['name' => $field->name, 'label' => $field->label, 'type' => $field->type])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(FormSubmission $submission): array
    {
        return [
            'id' => $submission->getKey(),
            'data' => $submission->data ?? [],
            'ip' => $submission->ip,
            'created_at' => $submission->created_at?->format(config('cms.datetime_format', 'd/m/Y H:i')),
        ];
    }
}
