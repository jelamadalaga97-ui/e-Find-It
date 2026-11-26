<?php
/**
 * EFindIt - Menu Configuration
 * Single source of truth for sidebar navigation per role/module.
 *
 * Structure:
 *   '<role_key>' => [
 *       'label'  => 'Display Name',
 *       'module' => '<directory_name>',
 *       'sections' => [
 *           'SECTION_NAME' => [
 *               [
 *                   'label'  => 'Menu Label',
 *                   'icon'   => 'bi-bootstrap-icon',
 *                   'file'   => 'page.php',
 *                   'match'  => ['page.php', 'other.php'], // optional: highlight on these pages too
 *                   'children' => [ ... ],  // optional: collapsible submenu items
 *               ],
 *           ],
 *       ],
 *   ],
 */

return [

    /* ====================================================
       ADMIN
       ==================================================== */

    'admin' => [
        'label'  => 'Administrator',
        'module' => 'admin',
        'sections' => [
            'MAIN' => [
                [
                    'label' => 'Dashboard',
                    'icon'  => 'bi-grid-fill',
                    'file'  => 'dashboard.php',
                    'match' => ['dashboard.php', 'index.php'],
                ],
                [
                    'label' => 'Manage Teachers',
                    'icon'  => 'bi-people',
                    'file'  => 'users.php',
                    'match' => ['users.php'],
                ],
                [
                    'label' => 'Submitted Reports',
                    'icon'  => 'bi-file-earmark-text',
                    'file'  => 'reports.php',
                    'match' => ['reports.php'],
                ],
                [
                    'label' => 'Retrieval Logs',
                    'icon'  => 'bi-clock-history',
                    'file'  => 'retrieval_logs.php',
                    'match' => ['retrieval_logs.php'],
                ],
            ],
        ],
    ],


    /* ====================================================
       TEACHER
       ==================================================== */

    'teacher' => [
        'label'  => 'Teacher',
        'module' => 'teacher',
        'sections' => [
            'MAIN' => [
                [
                    'label' => 'Dashboard',
                    'icon'  => 'bi-grid-fill',
                    'file'  => 'dashboard.php',
                    'match' => ['dashboard.php', 'index.php'],
                ],
                [
                    'label' => 'Reports',
                    'icon'  => 'bi-file-earmark-text',
                    'file'  => 'reports.php',
                    'match' => ['reports.php'],
                ],
                [
                    'label' => 'Retrieval History',
                    'icon'  => 'bi-clock-history',
                    'file'  => 'retrieval_history.php',
                    'match' => ['retrieval_history.php'],
                ],
            ],
        ],
    ],


    /* ====================================================
       DOCTOR
       ==================================================== */

    'doctor' => [
        'label'  => 'Doctor',
        'module' => 'doctor',
        'sections' => [
            'MAIN' => [
                [
                    'label' => 'Dashboard',
                    'icon'  => 'bi-grid-fill',
                    'file'  => 'dashboard.php',
                    'match' => ['dashboard.php', 'index.php'],
                ],
            ],
        ],
    ],


    /* ====================================================
       NURSE / AFHF
       ==================================================== */

    'nurse' => [
        'label'  => 'Nurse - AFHF',
        'module' => 'nurse',
        'sections' => [
            'MAIN' => [
                [
                    'label' => 'Dashboard',
                    'icon'  => 'bi-grid-fill',
                    'file'  => 'afhf_dashboard.php',
                    'match' => ['afhf_dashboard.php'],
                ],
            ],
        ],
    ],


    /* ====================================================
       NURSE 2 / Public Health Nurse
       ==================================================== */

    'nurse2' => [
        'label'  => 'Public Health Nurse',
        'module' => 'nurse2',
        'sections' => [
            'MAIN' => [
                [
                    'label' => 'Dashboard',
                    'icon'  => 'bi-grid-fill',
                    'file'  => 'dashboard.php',
                    'match' => ['dashboard.php'],
                ],
            ],
        ],
    ],


    /* ====================================================
       NURSE 3 / Triage Nurse
       ==================================================== */

    'nurse3' => [
        'label'  => 'Nurse - Triage',
        'module' => 'nurse3',
        'sections' => [
            'MAIN' => [
                [
                    'label' => 'Dashboard',
                    'icon'  => 'bi-grid-fill',
                    'file'  => 'dashboard.php',
                    'match' => ['dashboard.php'],
                ],
            ],
        ],
    ],


    /* ====================================================
       DENTIST
       ==================================================== */

    'dentist' => [
        'label'  => 'Dentist',
        'module' => 'dentist',
        'sections' => [
            'MAIN' => [
                [
                    'label' => 'Dashboard',
                    'icon'  => 'bi-grid-fill',
                    'file'  => 'dashboard.php',
                    'match' => ['dashboard.php'],
                ],
            ],
        ],
    ],


    /* ====================================================
       MIDWIFE
       ==================================================== */

    'midwife' => [
        'label'  => 'Midwife',
        'module' => 'midwife',
        'sections' => [
            'MAIN' => [
                [
                    'label' => 'Dashboard',
                    'icon'  => 'bi-grid-fill',
                    'file'  => 'dashboard.php',
                    'match' => ['dashboard.php'],
                ],
            ],
        ],
    ],


    /* ====================================================
       MEDTECH
       ==================================================== */

    'medtech' => [
        'label'  => 'Medical Technologist',
        'module' => 'medtech',
        'sections' => [
            'MAIN' => [
                [
                    'label' => 'Dashboard',
                    'icon'  => 'bi-grid-fill',
                    'file'  => 'dashboard.php',
                    'match' => ['dashboard.php'],
                ],
            ],
        ],
    ],


    /* ====================================================
       SANITARY INSPECTOR
       ==================================================== */

    'sanitary_inspector' => [
        'label'  => 'Sanitary Inspector',
        'module' => 'sanitary_inspector',
        'sections' => [
            'MAIN' => [
                [
                    'label' => 'Dashboard',
                    'icon'  => 'bi-grid-fill',
                    'file'  => 'dashboard.php',
                    'match' => ['dashboard.php'],
                ],
            ],
        ],
    ],


    /* ====================================================
       BHW
       ==================================================== */

    'bhw' => [
        'label'  => 'Barangay Health Worker',
        'module' => 'bhw',
        'sections' => [
            'MAIN' => [
                [
                    'label' => 'Dashboard',
                    'icon'  => 'bi-grid-fill',
                    'file'  => 'dashboard.php',
                    'match' => ['dashboard.php'],
                ],
            ],
        ],
    ],

];
