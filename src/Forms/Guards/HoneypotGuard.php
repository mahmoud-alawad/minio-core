<?php

namespace Minio\Forms\Guards;

use Illuminate\Http\Request;
use Minio\Models\Form;

/**
 * Bots fill the hidden "website" field, humans never see it.
 */
class HoneypotGuard implements FormGuard
{
    public function passes(Request $request, Form $form): bool
    {
        return ! $request->filled('website');
    }
}
