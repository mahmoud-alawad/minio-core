<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Minio\Http\Controllers\Admin\AuthController;
use Minio\Http\Controllers\Admin\BlockFieldController;
use Minio\Http\Controllers\Admin\FieldController;
use Minio\Http\Controllers\Admin\FormFieldController;
use Minio\Http\Controllers\Admin\FormSubmissionController;
use Minio\Http\Controllers\Admin\MailSettingsController;
use Minio\Http\Controllers\Admin\MediaController;
use Minio\Http\Controllers\Admin\MenuController;
use Minio\Http\Controllers\Admin\PageController;
use Minio\Http\Controllers\Admin\PageTransferController;
use Minio\Http\Controllers\Admin\PageTrashController;
use Minio\Http\Controllers\Admin\ProfileController;
use Minio\Http\Controllers\Admin\SearchController;
use Minio\Http\Controllers\Admin\SecurityController;
use Minio\Http\Controllers\Admin\SpaController;
use Minio\Support\AdminCrud;

Route::middleware('admin.locale')
    ->prefix(config('cms.admin_prefix', 'admin'))
    ->name('admin.')
    ->group(function () {
        Route::get('login', [AuthController::class, 'show'])->name('login');
        Route::post('login', [AuthController::class, 'store'])->name('login.store');
        Route::post('logout', [AuthController::class, 'destroy'])->middleware('admin.auth')->name('logout');
    });

Route::middleware(['admin.auth', 'admin.locale', 'admin.2fa', 'admin.spa'])
    ->prefix(config('cms.admin_prefix', 'admin'))
    ->name('admin.')
    ->group(function () {

        Route::get('/', [SpaController::class, 'dashboard'])
            ->middleware('permission:admin.access')->name('dashboard');

        Route::post('locale', function (Request $request) {
            $locale = $request->validate([
                'locale' => [
                    'required',
                    'string',
                    'in:'.implode(',', array_values(
                        \array_keys(config(
                            'localization.supportedLocales'
                        ))
                    )),
                ],
            ])['locale'];

            session(['admin_locale' => $locale]);

            return back();
        })->name('locale');

        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::get('search', SearchController::class)->name('search');
        Route::get('security', [SecurityController::class, 'show'])->name('security.show');
        Route::post('security/two-factor/verify', [SecurityController::class, 'verify'])
            ->withoutMiddleware('admin.2fa')->middleware('throttle:6,1')->name('security.verify');
        Route::post('security/two-factor', [SecurityController::class, 'startTwoFactor'])->name('security.two-factor.start');
        Route::post('security/two-factor/confirm', [SecurityController::class, 'confirmTwoFactor'])->middleware('throttle:6,1')->name('security.two-factor.confirm');
        Route::delete('security/two-factor', [SecurityController::class, 'disableTwoFactor'])->middleware('throttle:6,1')->name('security.two-factor.disable');
        Route::post('security/tokens', [SecurityController::class, 'storeToken'])->name('security.tokens.store');
        Route::delete('security/tokens/{token}', [SecurityController::class, 'destroyToken'])->name('security.tokens.destroy');

        /*
        |--------------------------------------------------------------------------
        | CRUD resources (config/admin.php "resources")
        |--------------------------------------------------------------------------
        |
        | The standard CRUD modules — users, roles, permissions, pages,
        | email-templates, field-groups, block-types, menus — are declared in
        | config/admin.php and registered here in a single pass by AdminCrud
        | (bulk-destroy + full Route::resource + permission middleware).
        | A resource whose "module" toggle is disabled in config/cms.php is
        | skipped, so a stripped-down build simply switches the toggle off.
        |
        */

        $modules = (array) config('cms.modules', []);

        // Registered ahead of the CRUD routes so "export" is not read as a page id.
        Route::get('pages/export', [PageTransferController::class, 'export'])
            ->middleware('permission:pages.view')->name('pages.export');
        Route::get('pages/trash', [PageTrashController::class, 'index'])
            ->middleware('permission:pages.view')->name('pages.trash');
        Route::post('pages/trash/{id}/restore', [PageTrashController::class, 'restore'])
            ->middleware('permission:pages.update')->name('pages.trash.restore');
        Route::delete('pages/trash/{id}', [PageTrashController::class, 'forceDelete'])
            ->middleware('permission:pages.delete')->name('pages.trash.force');
        Route::post('pages/import', [PageTransferController::class, 'import'])
            ->middleware('permission:pages.import')->name('pages.import');

        foreach ((array) config('admin.resources', []) as $resource) {
            $module = $resource['module'] ?? null;

            if ($module !== null && ($modules[$module] ?? true) === false) {
                continue;
            }

            AdminCrud::register($resource);
        }

        /*
        |--------------------------------------------------------------------------
        | Mail settings
        |--------------------------------------------------------------------------
        */

        Route::get('pages/{page}/preview', [PageController::class, 'preview'])
            ->middleware('permission:pages.update')->name('pages.preview');
        Route::post('pages/{page}/draft', [PageController::class, 'saveDraft'])
            ->middleware('permission:pages.update')->name('pages.draft.save');
        Route::delete('pages/{page}/draft', [PageController::class, 'discardDraft'])
            ->middleware('permission:pages.update')->name('pages.draft.discard');
        Route::get('pages/{page}/revisions', [PageController::class, 'revisions'])
            ->middleware('permission:pages.view')->name('pages.revisions');
        Route::post('pages/{page}/revisions/{revision}/restore', [PageController::class, 'restoreRevision'])
            ->middleware('permission:pages.update')->name('pages.revisions.restore');
        Route::post('pages/{page}/duplicate', [PageController::class, 'duplicate'])
            ->middleware('permission:pages.create')->name('pages.duplicate');

        Route::get('mail-settings', [MailSettingsController::class, 'edit'])
            ->middleware('permission:email_templates.update')->name('mail-settings.edit');
        Route::put('mail-settings', [MailSettingsController::class, 'update'])
            ->middleware('permission:email_templates.update')->name('mail-settings.update');
        Route::post('mail-settings/test', [MailSettingsController::class, 'test'])
            ->middleware('permission:email_templates.update')->name('mail-settings.test');

        Route::prefix('field-groups/{fieldGroup}/fields')
            ->name('field-groups.fields.')
            ->group(function () {
                Route::get('create', [FieldController::class, 'create'])
                    ->middleware('permission:field_groups.update')->name('create');
                Route::post('/', [FieldController::class, 'store'])
                    ->middleware('permission:field_groups.update')->name('store');
                Route::get('{field}/edit', [FieldController::class, 'edit'])
                    ->middleware('permission:field_groups.update')->name('edit');
                Route::put('{field}', [FieldController::class, 'update'])
                    ->middleware('permission:field_groups.update')->name('update');
                Route::delete('{field}', [FieldController::class, 'destroy'])
                    ->middleware('permission:field_groups.update')->name('destroy');
            });

        Route::prefix('block-types/{blockType}/fields')
            ->name('block-types.fields.')
            ->group(function () {
                Route::get('create', [BlockFieldController::class, 'create'])
                    ->middleware('permission:block_types.update')->name('create');
                Route::post('/', [BlockFieldController::class, 'store'])
                    ->middleware('permission:block_types.update')->name('store');
                Route::get('{field}/edit', [BlockFieldController::class, 'edit'])
                    ->middleware('permission:block_types.update')->name('edit');
                Route::put('{field}', [BlockFieldController::class, 'update'])
                    ->middleware('permission:block_types.update')->name('update');
                Route::delete('{field}', [BlockFieldController::class, 'destroy'])
                    ->middleware('permission:block_types.update')->name('destroy');
            });

        Route::prefix('forms/{form}/fields')
            ->name('forms.fields.')
            ->group(function () {
                Route::get('create', [FormFieldController::class, 'create'])
                    ->middleware('permission:forms.update')->name('create');
                Route::post('/', [FormFieldController::class, 'store'])
                    ->middleware('permission:forms.update')->name('store');
                Route::get('{field}/edit', [FormFieldController::class, 'edit'])
                    ->middleware('permission:forms.update')->name('edit');
                Route::put('{field}', [FormFieldController::class, 'update'])
                    ->middleware('permission:forms.update')->name('update');
                Route::delete('{field}', [FormFieldController::class, 'destroy'])
                    ->middleware('permission:forms.update')->name('destroy');
            });

        Route::get('forms/{form}/submissions/export', [FormSubmissionController::class, 'export'])
            ->middleware('permission:forms.view')->name('forms.submissions.export');
        Route::delete('forms/{form}/submissions', [FormSubmissionController::class, 'bulkDestroy'])
            ->middleware('permission:forms.delete')->name('forms.submissions.bulkDestroy');
        Route::get('forms/{form}/submissions', [FormSubmissionController::class, 'index'])
            ->middleware('permission:forms.view')->name('forms.submissions.index');
        Route::get('forms/{form}/submissions/{submission}', [FormSubmissionController::class, 'show'])
            ->middleware('permission:forms.view')->name('forms.submissions.show');
        Route::get('forms/{form}/submissions/{submission}/files/{field}', [FormSubmissionController::class, 'download'])
            ->middleware('permission:forms.view')->name('forms.submissions.download');
        Route::delete('forms/{form}/submissions/{submission}', [FormSubmissionController::class, 'destroy'])
            ->middleware('permission:forms.delete')->name('forms.submissions.destroy');

        Route::get('media', [MediaController::class, 'index'])
            ->middleware('permission:media.view')->name('media.index');
        Route::get('media/picker', [MediaController::class, 'picker'])
            ->middleware('permission:media.view')->name('media.picker');
        Route::post('media', [MediaController::class, 'store'])
            ->middleware('permission:media.create')->name('media.store');
        Route::put('media/{media}', [MediaController::class, 'update'])
            ->middleware('permission:media.update')->name('media.update')->whereNumber('media');
        Route::post('media/move', [MediaController::class, 'move'])
            ->middleware('permission:media.update')->name('media.move');
        Route::post('media/folders', [MediaController::class, 'storeFolder'])
            ->middleware('permission:media.update')->name('media.folders.store');
        Route::put('media/folders/{folder}', [MediaController::class, 'updateFolder'])
            ->middleware('permission:media.update')->name('media.folders.update');
        Route::delete('media/folders/{folder}', [MediaController::class, 'destroyFolder'])
            ->middleware('permission:media.update')->name('media.folders.destroy');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])
            ->middleware('permission:media.delete')->name('media.destroy');
        Route::delete('media', [MediaController::class, 'bulkDestroy'])
            ->middleware('permission:media.delete')->name('media.bulkDestroy');
        Route::get('media/export', [MediaController::class, 'export'])
            ->middleware('permission:media.view')->name('media.export');

        Route::get('menus/{menu}/manage', [MenuController::class, 'manage'])
            ->middleware('permission:menus.update')->name('menus.manage');

        Route::get('menus/{menu}/settings', [MenuController::class, 'settings'])
            ->middleware('permission:menus.update')->name('menus.settings');

        Route::get('menus/{menu}/items', [MenuController::class, 'getItems'])
            ->middleware('permission:menus.view')->name('menus.items');

        Route::post('menus/items', [MenuController::class, 'addItem'])
            ->middleware('permission:menus.update')->name('menus.items.add');

        Route::put('menus/items/{menuItem}', [MenuController::class, 'updateItem'])
            ->middleware('permission:menus.update')->name('menus.items.update');

        Route::delete('menus/items/{menuItem}', [MenuController::class, 'deleteItem'])
            ->middleware('permission:menus.update')->name('menus.items.delete');

        Route::post('menus/reorder', [MenuController::class, 'reorder'])
            ->middleware('permission:menus.update')->name('menus.reorder');

        Route::get('{path}', SpaController::class)
            ->where('path', '.*')
            ->middleware('permission:admin.access')->name('spa');
    });
