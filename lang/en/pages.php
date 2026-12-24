<?php

return [
    'trash' => [
        'title' => 'Trash',
        'link' => 'Trash',
        'empty' => 'The trash is empty.',
        'restore' => 'Restore',
        'forever' => 'Delete permanently',
        'deleted_at' => 'Deleted',
        'confirm' => 'Delete this page permanently? This cannot be undone.',
        'restored' => 'Page restored.',
    ],

    'import' => [
        'button' => 'Import',
        'export' => 'Export',
        'done' => 'Imported {created} page(s), skipped {skipped}.',
        'invalid' => 'The file is not a valid pages export.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Page
    |--------------------------------------------------------------------------
    */

    'title' => 'Pages',

    'description' => 'Manage the website pages.',

    'create' => 'New page',

    'edit' => 'Edit page',

    'show' => 'Page detail',

    /*
    |--------------------------------------------------------------------------
    | Fields
    |--------------------------------------------------------------------------
    */

    'fields' => [

        'title' => 'Title',

        'slug' => 'Slug',

        'description' => 'Content',

        'content' => 'Content',

        'content_mode_rich_text' => 'Rich text',

        'content_mode_blocks' => 'Blocks',

        'content_mode_builder' => 'Page builder',

        'builder_load_failed' => 'The page builder could not be loaded. Run "npm install" in the Minio package, rebuild the assets and reload.',

        'preview_notice' => 'Preview of the saved page (status: :status). Only editors can see this.',

        'builder_fullscreen' => 'Full screen',

        'builder_exit_fullscreen' => 'Exit full screen',

        'content_rich_text' => 'Text',

        'content_blocks_description' => 'Build the page with reusable, translatable blocks.',

        'content_add_block' => 'Add block',

        'content_no_block_types' => 'No block types defined yet. Create one under Settings > Block types.',

        'thumbnail' => 'Image',

        'meta_title' => 'Meta title',

        'meta_description' => 'Meta description',

        'meta_keywords' => 'Meta keywords',

        'canonical_url' => 'Canonical URL',

        'robots' => 'Robots',

        'parent' => 'Parent page',

        'status' => 'Status',

        'unpublish_at' => 'Unpublish at',
        'published_at' => 'Published at',

        'created_at' => 'Created at',

        'updated_at' => 'Updated at',
    ],

    /*
    |--------------------------------------------------------------------------
    | Placeholders
    |--------------------------------------------------------------------------
    */

    'placeholders' => [

        'title' => 'Page title',

        'slug' => 'about-us',

        'description' => 'Page content...',

        'thumbnail' => 'Page image',

        'meta_title' => 'SEO title',

        'meta_description' => 'SEO description (maximum 160 characters)',

        'meta_keywords' => 'keyword1, keyword2, keyword3',

        'canonical_url' => 'https://example.com/about-us',
    ],

    /*
    |--------------------------------------------------------------------------
    | Descriptions
    |--------------------------------------------------------------------------
    */

    'descriptions' => [

        'status' => 'Published pages are visible to everyone, drafts are hidden, private pages are only reachable via a direct link.',

        'unpublish_at' => 'Optional. The page disappears from the site at this date and time.',
        'published_at' => 'If empty and the status is "Published", it is set to now automatically.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Status
    |--------------------------------------------------------------------------
    */

    'status' => [

        'draft' => 'Draft',

        'published' => 'Published',

        'in_review' => 'In review',
        'private' => 'Private',
    ],

    /*
    |--------------------------------------------------------------------------
    | Robots
    |--------------------------------------------------------------------------
    */

    'robots' => [

        'index_follow' => 'Index, Follow',

        'index_nofollow' => 'Index, No Follow',

        'noindex_follow' => 'No Index, Follow',

        'noindex_nofollow' => 'No Index, No Follow',
    ],

    /*
    |--------------------------------------------------------------------------
    | Messages
    |--------------------------------------------------------------------------
    */

    'created' => 'Page created successfully.',

    'updated' => 'Page updated successfully.',

    'deleted' => 'Page deleted successfully.',

    'confirm_delete' => 'Are you sure you want to delete this page?',

    'empty' => 'No pages found.',

    'search' => 'Search page...',

    'draft' => [
        'found' => 'An unpublished draft was found, saved on',
        'restore' => 'Restore draft',
        'discard' => 'Discard',
        'save' => 'Save draft',
        'autosaved' => 'Draft saved automatically',
        'live_preview' => 'Live preview',
        'saved' => 'Draft saved',
        'discarded' => 'Draft discarded',
    ],

    'versions' => [
        'title' => 'Versions',
        'empty' => 'No versions yet.',
        'current' => 'Current',
        'restore' => 'Restore this version',
        'confirm' => 'The page will be reverted to this version. The current state stays in the history.',
        'restored' => 'Version restored',
        'restored_summary' => 'Restored version #:id',
    ],
];
