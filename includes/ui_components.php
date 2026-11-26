<?php
/**
 * UI Components - Unified action button helpers
 * Single source of truth for Edit / Delete / View / New Visit buttons
 */

/**
 * Render an action button
 *
 * @param string $type    Button type: 'edit', 'delete', 'view', 'new-visit', 'download', 'custom'
 * @param array  $options Options: href, onclick, data-*, title, disabled, class, icon, label
 * @return string HTML for the button
 */
function actionButton(string $type, array $options = []): string {
    $defaults = [
        'href'      => null,
        'onclick'   => null,
        'data'      => [],
        'title'     => '',
        'disabled'  => false,
        'class'     => '',
        'icon'      => null,
        'label'     => '',
        'attributes'=> '',
    ];
    $o = array_merge($defaults, $options);

    $icons = [
        'edit'       => 'bi-pencil',
        'delete'     => 'bi-trash',
        'view'       => 'bi-eye',
        'new-visit'  => 'bi-plus-circle',
        'download'   => 'bi-download',
        'reset'      => 'bi-key',
        'activate'   => 'bi-person-check',
        'deactivate' => 'bi-person-x',
        'print'      => 'bi-printer',
        'email'      => 'bi-envelope',
    ];

    $labels = [
        'edit'       => 'Edit',
        'delete'     => 'Delete',
        'view'       => 'View',
        'new-visit'  => 'New Visit',
        'download'   => 'Download',
        'reset'      => 'Reset',
        'activate'   => 'Activate',
        'deactivate' => 'Deactivate',
        'print'      => 'Print',
        'email'      => 'Email',
    ];

    $iconClass = $o['icon'] ?? ($icons[$type] ?? '');
    $label = $o['label'] ?: ($labels[$type] ?? ucfirst($type));

    $btnClasses = ['btn-action', "btn-action-{$type}"];
    if ($o['class']) {
        $btnClasses[] = $o['class'];
    }

    $dataAttrs = '';
    foreach ($o['data'] as $key => $value) {
        $dataAttrs .= ' data-' . e($key) . '="' . e($value) . '"';
    }

    $disabledAttr = $o['disabled'] ? ' disabled aria-disabled="true"' : '';
    $titleAttr = $o['title'] ? ' title="' . e($o['title']) . '"' : '';

    $tag = $o['href'] ? 'a' : 'button';
    $hrefAttr = $o['href'] ? ' href="' . e($o['href']) . '"' : '';
    $onclickAttr = $o['onclick'] ? ' onclick="' . e($o['onclick']) . '"' : '';

    $html = "<{$tag} class=\"" . e(implode(' ', $btnClasses)) . "\"{$hrefAttr}{$onclickAttr}{$dataAttrs}{$titleAttr}{$disabledAttr}{$o['attributes']}>";
    if ($iconClass) {
        $html .= "<i class=\"bi {$iconClass}\"></i>";
    }
    $html .= "<span>" . e($label) . "</span>";
    $html .= "</{$tag}>";

    return $html;
}

/**
 * Render a group of action buttons
 *
 * @param array $buttons Array of button configs, each passed to actionButton()
 * @param array $groupOptions Options: class, attributes
 * @return string HTML for the button group
 */
function actionButtonGroup(array $buttons, array $groupOptions = []): string {
    $defaults = [
        'class'      => 'btn-action-group',
        'attributes' => '',
    ];
    $o = array_merge($defaults, $groupOptions);

    $html = "<div class=\"" . e($o['class']) . "\"{$o['attributes']}>";
    foreach ($buttons as $btn) {
        if (is_string($btn)) {
            $html .= $btn;
        } elseif (is_array($btn)) {
            $type = $btn['type'] ?? 'custom';
            unset($btn['type']);
            $html .= actionButton($type, $btn);
        }
    }
    $html .= "</div>";

    return $html;
}

/**
 * Render standard record action buttons (Edit, View, Delete)
 *
 * @param array $record   Record data (must have 'id')
 * @param array $options  Options: editUrl, viewUrl, deleteUrl, deleteConfirm, customButtons
 * @return string HTML for the action button group
 */
function recordActions(array $record, array $options = []): string {
    $defaults = [
        'editUrl'      => null,
        'viewUrl'      => null,
        'deleteUrl'    => null,
        'deleteConfirm'=> 'Are you sure you want to delete this record?',
        'customButtons'=> [],
        'editLabel'    => 'Edit',
        'viewLabel'    => 'View',
        'deleteLabel'  => 'Delete',
    ];
    $o = array_merge($defaults, $options);

    $id = $record['id'] ?? 0;

    $buttons = [];

    if ($o['editUrl']) {
        $url = str_replace('{id}', $id, $o['editUrl']);
        $buttons[] = ['type' => 'edit', 'href' => $url, 'label' => $o['editLabel']];
    }

    if ($o['viewUrl']) {
        $url = str_replace('{id}', $id, $o['viewUrl']);
        $buttons[] = ['type' => 'view', 'href' => $url, 'label' => $o['viewLabel']];
    }

    if ($o['deleteUrl']) {
        $url = str_replace('{id}', $id, $o['deleteUrl']);
        $buttons[] = [
            'type' => 'delete',
            'href' => $url,
            'label' => $o['deleteLabel'],
            'data' => ['confirm' => $o['deleteConfirm']],
        ];
    }

    foreach ($o['customButtons'] as $customBtn) {
        $buttons[] = $customBtn;
    }

    return actionButtonGroup($buttons);
}

/**
 * Render patient-specific action buttons
 *
 * @param array $patient  Patient data
 * @param array $options  Additional options
 * @return string HTML for the action button group
 */
function patientActions(array $patient, array $options = []): string {
    $id = $patient['id'] ?? 0;
    $baseUrl = $options['baseUrl'] ?? '';

    return recordActions($patient, array_merge($options, [
        'editUrl'     => $baseUrl ? "{$baseUrl}/patients/edit.php?id={id}" : null,
        'viewUrl'     => $baseUrl ? "{$baseUrl}/patients/view.php?id={id}" : null,
        'deleteUrl'   => $baseUrl ? "{$baseUrl}/patients/delete.php?id={id}" : null,
        'deleteConfirm' => 'Are you sure you want to delete this patient record? This action cannot be undone.',
        'customButtons' => [
            ['type' => 'new-visit', 'href' => $baseUrl ? "{$baseUrl}/visits/new.php?patient_id={$id}" : null, 'label' => 'New Visit'],
        ],
    ]));
}

/**
 * Render report-specific action buttons
 *
 * @param array $report   Report data
 * @param array $options  Additional options
 * @return string HTML for the action button group
 */
function reportActions(array $report, array $options = []): string {
    $id = $report['id'] ?? 0;
    $baseUrl = $options['baseUrl'] ?? '';

    return recordActions($report, array_merge($options, [
        'editUrl'     => $baseUrl ? "{$baseUrl}/reports/add.php?edit={id}" : null,
        'viewUrl'     => $baseUrl ? "{$baseUrl}/reports/view.php?id={id}" : null,
        'deleteUrl'   => $baseUrl ? "{$baseUrl}/reports/delete.php?id={id}" : null,
        'deleteConfirm' => 'Are you sure you want to delete this report? This action cannot be undone.',
    ]));
}

/**
 * Render user/teacher action buttons
 *
 * @param array $user    User data
 * @param array $options Additional options
 * @return string HTML for the action button group
 */
function userActions(array $user, array $options = []): string {
    $id = $user['id'] ?? 0;
    $baseUrl = $options['baseUrl'] ?? '';
    $isAdmin = $options['isAdmin'] ?? false;
    $isCurrentUser = $options['isCurrentUser'] ?? false;

    if ($isAdmin || $isCurrentUser) {
        return '<span class="text-muted small">Protected</span>';
    }

    $buttons = [
        ['type' => 'edit', 'href' => $baseUrl ? "{$baseUrl}/admin/edit_user.php?id={$id}" : null, 'label' => 'Edit'],
    ];

    if ($user['status'] === 'inactive') {
        $buttons[] = [
            'type' => 'activate',
            'href' => $baseUrl ? "{$baseUrl}/admin/deactivate_user.php?action=activate&id={$id}" : null,
            'label' => 'Activate',
            'data' => ['confirm' => 'Are you sure you want to activate this teacher account? The account will be able to log in.'],
        ];
    } else {
        $buttons[] = [
            'type' => 'deactivate',
            'href' => $baseUrl ? "{$baseUrl}/admin/deactivate_user.php?action=deactivate&id={$id}" : null,
            'label' => 'Deactivate',
            'data' => ['confirm' => 'Are you sure you want to deactivate this teacher account? The account will be unable to log in until reactivated.'],
        ];
    }

    $buttons[] = ['type' => 'reset', 'onclick' => "resetPassword({$id})", 'label' => 'Reset Password'];

    return actionButtonGroup($buttons);
}

