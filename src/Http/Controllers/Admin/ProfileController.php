<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Minio\Http\Controllers\Controller;
use Minio\Services\Admin\AdminApiPresenter;

class ProfileController extends Controller
{
    public function edit(): JsonResponse
    {
        /** @var Model $user */
        $user = Auth::user();

        $fields = $this->fields($user);

        return response()->json(app(AdminApiPresenter::class)->singleton(
            __('admin.users.profile'),
            $fields,
            collect($fields)->mapWithKeys(fn (array $field, string $name) => [
                $name => $name === 'password' ? '' : $user->getAttribute($name),
            ])->all(),
        ));
    }

    public function update(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate($this->rules($user));

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        if ($request->expectsJson()) {
            return response()->json(['message' => __('admin.updated')]);
        }

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', __('admin.updated'));
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(Model $user): array
    {
        return [
            'name' => [
                'type' => 'text',
                'label' => 'admin.users.fields.name',
                'placeholder' => 'admin.users.placeholders.name',
                'rules' => ['required', 'string', 'max:255'],
            ],

            'email' => [
                'type' => 'email',
                'label' => 'admin.users.fields.email',
                'placeholder' => 'admin.users.placeholders.email',
                'rules' => [
                    'required',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email')->ignore($user->id),
                ],
            ],

            'password' => [
                'type' => 'password',
                'label' => 'admin.users.fields.password',
                'placeholder' => 'admin.users.placeholders.password',
                'rules' => ['nullable', 'string', 'min:8'],
            ],

            'phone' => [
                'type' => 'tel',
                'label' => 'admin.users.fields.phone',
                'placeholder' => 'admin.users.placeholders.phone',
                'rules' => ['nullable', 'string', 'max:50'],
            ],

            'locale' => [
                'type' => 'select',
                'label' => 'admin.users.fields.locale',
                'options' => [
                    'it' => 'Italiano',
                    'en' => 'English',
                    'ar' => 'العربية',
                ],
                'rules' => ['nullable', 'string', 'max:10'],
            ],

            'timezone' => [
                'type' => 'select',
                'label' => 'admin.users.fields.timezone',
                'options' => collect(timezone_identifiers_list())
                    ->mapWithKeys(fn (string $timezone) => [$timezone => $timezone])
                    ->all(),
                'rules' => ['nullable', 'timezone'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Model $user): array
    {
        return collect($this->fields($user))
            ->map(fn (array $field) => $field['rules'])
            ->all();
    }
}
