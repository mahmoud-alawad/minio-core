<?php

return [

    'title' => 'Menus',
    'description' => 'Manage navigation menus for your website.',
    'create' => 'New menu',
    'edit' => 'Edit menu',
    'manage' => 'Builder',
    'builder_description' => 'Drag and drop to organize your menu items.',

    'empty' => 'No menus found.',
    'empty_items' => 'No menu items yet. Click "Add item" to get started.',
    'confirm_delete' => 'Are you sure you want to delete this menu and all its items?',

    'fields' => [
        'name' => 'Name',
        'slug' => 'Slug',
        'location' => 'Location',
        'items' => 'Items',
        'created_at' => 'Created at',
    ],

    'placeholders' => [
        'name' => 'Main navigation',
        'slug' => 'main-navigation',
    ],

    'locations' => [
        'header' => 'Header',
        'footer' => 'Footer',
    ],

    'builder' => [
        'draft' => 'Draft',
        'active' => 'Active',
        'settings' => 'Menu settings',
        'structure' => 'Menu structure',
        'drag_handle' => 'Drag to reorder',
        'expand' => 'Expand',
        'collapse' => 'Collapse',
        'expand_all' => 'Expand all',
        'collapse_all' => 'Collapse all',
        'move_up' => 'Move up',
        'move_down' => 'Move down',
        'indent' => 'Make sub-item',
        'outdent' => 'Move out one level',
        'empty_hint' => 'Add pages or links from the panel to build your menu.',
        'add_items' => 'Add items',
        'add_to_menu' => 'Add to menu',
        'add_selected' => 'Add :count to menu',
        'already_in_menu' => 'Already in this menu',
        'select_all' => 'Select all',
        'added' => ':count item(s) added',
        'confirm_delete_children' => 'This item and all its sub-items will be removed.',
        'drag_hint' => 'Drag the handle to reorder. Drop on the middle of an item to make it a sub-item.',
        'add_item' => 'Add item',
        'add_from' => 'Add :type',
        'add_url' => 'Add URL',
        'search_placeholder' => 'Search :type...',
        'no_results' => 'No results',
        'edit_item' => 'Edit item',
        'delete_item' => 'Remove',
        'label' => 'Label',
        'type' => 'Type',
        'url' => 'URL',
        'target' => 'Target',
        'linked_item' => 'Linked item',
        'save' => 'Save changes',
        'saving' => 'Saving...',
        'saved' => 'Saved',
        'no_items' => 'No items in this menu.',
        'url_type' => 'Custom URL',
        'inactive' => 'Inactive',
        'same_tab' => 'Same tab',
        'new_tab' => 'New tab',

        // One label per model registered in Minio\Support\MenuItemTypes.
        'types' => [
            'page' => 'Page',
        ],
    ],

    'tab' => 'Menu Settings',
];
