<?php

namespace Minio\Http\Controllers;

use Minio\Models\Form;
use Minio\Services\FormSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormSubmissionController extends Controller
{
    public function __construct(
        private readonly FormSubmissionService $submissions,
    ) {}

    public function show(Request $request, Form $form): View
    {
        abort_unless($form->isActive(), 404);

        return view('site.forms.show', [
            'form' => $form,
            'succeeded' => (bool) session("forms.succeeded.{$form->getKey()}"),
        ]);
    }

    public function store(Request $request, Form $form): RedirectResponse
    {
        abort_unless($form->isActive(), 404);

        if ($this->submissions->blockedBy($request, $form) !== null) {
            return $this->success($form);
        }

        $this->submissions->store($request, $form);

        return $this->success($form);
    }

    private function success(Form $form): RedirectResponse
    {
        session()->flash("forms.succeeded.{$form->getKey()}", true);

        return redirect()->back();
    }
}