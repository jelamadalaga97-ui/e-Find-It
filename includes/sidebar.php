<?php
/**
 * ============================================================
 * RHU SYSTEM - GLOBAL SIDEBAR
 * ============================================================
 *
 * Shared sidebar for:
 * - Doctor
 * - Admin
 * - Nurse / AFHF
 * - Nurse 2 / Public Health Nurse
 * - Nurse 3 / Triage
 * - Dentist
 * - Midwife
 * - MedTech
 * - Sanitary Inspector
 * - BHW
 *
 * IMPORTANT:
 * Main mobile sidebar open/close is controlled by:
 * assets/js/main.js
 *
 * This file only:
 * - determines role/module
 * - renders menu
 * - handles active menu
 * - handles collapsible submenu groups
 * ============================================================
 */


/* ============================================================
   SESSION
   ============================================================ */

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}


/* ============================================================
   UI COMPONENTS
   ============================================================ */

$uiComponentsPath =
    __DIR__ . '/ui_components.php';

if (file_exists($uiComponentsPath)) {
    require_once $uiComponentsPath;
}


/* ============================================================
   CONSTANTS / BASE URL
   ============================================================ */

if (!defined('BASE_URL')) {

    $constantsPath =
        __DIR__ . '/../config/constants.php';

    if (file_exists($constantsPath)) {
        require_once $constantsPath;
    }
}


/*
 * Normalize BASE_URL.
 *
 * Examples:
 *
 * Live:
 * /
 *
 * Local:
 * /rhu_system/
 */

$sidebar_base_url =
    defined('BASE_URL')
        ? rtrim(BASE_URL, '/') . '/'
        : (defined('APP_URL')
            ? rtrim(APP_URL, '/') . '/'
            : '/');


/* ============================================================
   LOAD MENU CONFIG
   ============================================================ */

$menuConfigPath =
    __DIR__ . '/../config/menu_config.php';


/*
 * menu_config.php uses:
 *
 * return [
 *     ...
 * ];
 *
 * Therefore the returned array MUST be assigned
 * to $role_menus.
 */
$role_menus = [];


if (file_exists($menuConfigPath)) {

    $loadedMenuConfig =
        require $menuConfigPath;


    if (is_array($loadedMenuConfig)) {

        $role_menus =
            $loadedMenuConfig;

    } else {

        error_log(
            'RHU Sidebar: menu_config.php did not return an array.'
        );
    }

} else {

    error_log(
        'RHU Sidebar: menu_config.php not found at ' .
        $menuConfigPath
    );
}


/* ============================================================
   SAFE FALLBACK MENU
   ============================================================
   This is used ONLY if menu_config.php cannot be loaded.

   IMPORTANT:
   Do not duplicate all menu links here.
   menu_config.php is the single source of truth.
   ============================================================ */

if (empty($role_menus)) {

    $role_menus = [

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
                        'match' => [
                            'dashboard.php',
                            'index.php'
                        ]
                    ]

                ]

            ]

        ],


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
                        'match' => [
                            'dashboard.php',
                            'index.php'
                        ]
                    ]

                ]

            ]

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
                        'match' => [
                            'dashboard.php',
                            'index.php'
                        ]
                    ]

                ]

            ]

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
                        'match' => [
                            'afhf_dashboard.php'
                        ]
                    ]

                ]

            ]

        ],


        /* ====================================================
           NURSE 2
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
                        'match' => [
                            'dashboard.php'
                        ]
                    ]

                ]

            ]

        ],


        /* ====================================================
           NURSE 3
           ==================================================== */

        'nurse3' => [

            'label'  => 'Triage Nurse',
            'module' => 'nurse3',

            'sections' => [

                'MAIN' => [

                    [
                        'label' => 'Dashboard',
                        'icon'  => 'bi-grid-fill',
                        'file'  => 'dashboard.php',
                        'match' => [
                            'dashboard.php'
                        ]
                    ]

                ]

            ]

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
                        'match' => [
                            'dashboard.php'
                        ]
                    ]

                ]

            ]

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
                        'match' => [
                            'dashboard.php'
                        ]
                    ]

                ]

            ]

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
                        'match' => [
                            'dashboard.php'
                        ]
                    ]

                ]

            ]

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
                        'match' => [
                            'dashboard.php'
                        ]
                    ]

                ]

            ]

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
                        'match' => [
                            'dashboard.php'
                        ]
                    ]

                ]

            ]

        ]

    ];
}


/* ============================================================
    CURRENT PAGE / MODULE
    ============================================================ */

$current_uri =
    $_SERVER['REQUEST_URI']
    ?? '';

$current_script =
    $_SERVER['PHP_SELF']
    ?? '';

$current_page =
    basename($current_script);


/* ============================================================
   DETECT MODULE FROM URL
   ============================================================ */

$detected_module = '';

/*
 * Detect module from the directory segment
 * immediately before the PHP filename.
 *
 * Examples:
 *   /admin/dashboard.php    → admin
 *   /teacher/reports.php    → teacher
 *   /dashboard.php          → (no match)
 */

if (
    preg_match(
        '#/([^/]+)/[^/]+\.php#i',
        $current_script,
        $moduleMatch
    )
) {

    $detected_module =
        strtolower(
            preg_replace(
                '/[^a-z0-9_-]/i',
                '',
                $moduleMatch[1]
            )
        );
}


/* ============================================================
   SESSION ROLE
   ============================================================ */

$session_role =
    strtolower(
        trim(
            $_SESSION['role']
            ?? ''
        )
    );


$assigned_module =
    strtolower(
        trim(
            $_SESSION['assigned_module']
            ?? ''
        )
    );


/* ============================================================
   NORMALIZE ROLE
   ============================================================ */

$user_role = '';


/*
 * URL module has priority because this guarantees that
 * /admin/... uses Admin menu.
 */

$knownModules = [

    'doctor',
    'admin',
    'teacher',
    'nurse',
    'nurse2',
    'nurse3',
    'dentist',
    'midwife',
    'medtech',
    'sanitary_inspector',
    'bhw'

];


if (
    in_array(
        $detected_module,
        $knownModules,
        true
    )
) {

    $user_role =
        $detected_module;
}


/* ============================================================
   SHARED PROFILE PAGE
   ============================================================ */

if (
    $detected_module === 'profile' ||
    $user_role === ''
) {

    /*
     * Nurse variants use assigned_module.
     */

    if (
        $session_role === 'nurse'
    ) {

        if (
            in_array(
                $assigned_module,
                [
                    'nurse',
                    'nurse2',
                    'nurse3'
                ],
                true
            )
        ) {

            $user_role =
                $assigned_module;

        } else {

            $user_role =
                'nurse';
        }

    } elseif (
        in_array(
            $session_role,
            [
                'sanitary inspector',
                'sanitary_inspector',
                'sanitary-inspector'
            ],
            true
        )
    ) {

        $user_role =
            'sanitary_inspector';

    } elseif (
        in_array(
            $session_role,
            [
                'medtech',
                'medical technologist',
                'medical_technologist',
                'medical-technologist'
            ],
            true
        )
    ) {

        $user_role =
            'medtech';

    } elseif (
        $session_role !== ''
    ) {

        $user_role =
            str_replace(
                [
                    ' ',
                    '-'
                ],
                '_',
                $session_role
            );
    }
}


/* ============================================================
   FINAL FALLBACK
   ============================================================ */

if (
    $user_role === '' ||
    !isset(
        $role_menus[
            $user_role
        ]
    )
) {

    /*
     * Safest fallback.
     */

    if (
        isset(
            $role_menus[
                'nurse'
            ]
        )
    ) {

        $user_role =
            'nurse';

    } else {

        $firstRole =
            array_key_first(
                $role_menus
            );

        $user_role =
            $firstRole ?: '';
    }
}


/* ============================================================
   MENU
   ============================================================ */

$menu =
    $role_menus[
        $user_role
    ]
    ?? [
        'module'   => '',
        'sections' => []
    ];


$sidebar_base_module =
    $menu['module']
    ?? $user_role;


$sections =
    $menu['sections']
    ?? [];


/* ============================================================
   PROFILE
   ============================================================ */

$raw_user_name =
    $_SESSION['full_name']
    ?? $_SESSION['fullname']
    ?? $_SESSION['username']
    ?? 'User';


$sidebar_user_name =
    htmlspecialchars(
        $raw_user_name,
        ENT_QUOTES,
        'UTF-8'
    );


$profile_pic_name =
    basename(
        $_SESSION['profile_pic']
        ?? ''
    );


$sidebar_avatar_url =
    null;


if (
    $profile_pic_name !== ''
) {

    /*
     * Browser URL
     */

    $avatarUrl =
        $sidebar_base_url .
        'uploads/profile_pics/' .
        rawurlencode(
            $profile_pic_name
        );


    /*
     * Server filesystem path
     */

    $basePath =
        parse_url(
            $sidebar_base_url,
            PHP_URL_PATH
        );


    $basePath =
        trim(
            $basePath ?: '',
            '/'
        );


    $documentRoot =
        rtrim(
            $_SERVER[
                'DOCUMENT_ROOT'
            ] ?? '',
            '/\\'
        );


    $avatarServerPath =
        $documentRoot;


    if (
        $basePath !== ''
    ) {

        $avatarServerPath .=
            '/' .
            $basePath;
    }


    $avatarServerPath .=
        '/uploads/profile_pics/' .
        $profile_pic_name;


    if (
        is_file(
            $avatarServerPath
        )
    ) {

        $sidebar_avatar_url =
            $avatarUrl;
    }
}


/* ============================================================
   USER INITIALS
   ============================================================ */

function sidebar_get_initials(
    string $name
): string {

    $name =
        trim($name);


    if ($name === '') {
        return 'U';
    }


    $parts =
        preg_split(
            '/\s+/',
            $name
        );


    $parts =
        array_values(
            array_filter(
                $parts
            )
        );


    if (
        count($parts) === 1
    ) {

        return strtoupper(
            substr(
                $parts[0],
                0,
                1
            )
        );
    }


    $first =
        substr(
            $parts[0],
            0,
            1
        );


    $last =
        substr(
            $parts[
                count($parts) - 1
            ],
            0,
            1
        );


    return strtoupper(
        $first . $last
    );
}


$sidebar_initials =
    htmlspecialchars(
        sidebar_get_initials(
            $raw_user_name
        ),
        ENT_QUOTES,
        'UTF-8'
    );


/* ============================================================
   ROLE DISPLAY NAME
   ============================================================ */

$roleDisplayNames = [

    'doctor' =>
        'Doctor',

    'admin' =>
        'Administrator',

    'teacher' =>
        'Teacher',

    'nurse' =>
        'Nurse - AFHF',

    'nurse2' =>
        'Public Health Nurse',

    'nurse3' =>
        'Nurse - Triage',

    'dentist' =>
        'Dentist',

    'midwife' =>
        'Midwife',

    'medtech' =>
        'Medical Technologist',

    'sanitary_inspector' =>
        'Sanitary Inspector',

    'bhw' =>
        'Barangay Health Worker'

];


$sidebar_role_name =
    htmlspecialchars(
        $roleDisplayNames[
            $user_role
        ]
        ?? ucwords(
            str_replace(
                '_',
                ' ',
                $user_role
            )
        ),
        ENT_QUOTES,
        'UTF-8'
    );


/* ============================================================
   ACTIVE MENU HELPER
   ============================================================ */

function sidebar_item_is_active(
    array $item,
    string $currentPage
): bool {

    /*
     * Explicit matching pages.
     */

    if (
        isset(
            $item['match']
        )
    ) {

        $matches =
            is_array(
                $item['match']
            )
                ? $item['match']
                : [
                    $item['match']
                ];


        foreach (
            $matches
            as $match
        ) {

            if (
                basename(
                    $match
                ) ===
                $currentPage
            ) {

                return true;
            }
        }
    }


    /*
     * Main file.
     */

    if (
        isset(
            $item['file']
        ) &&
        basename(
            $item['file']
        ) ===
        $currentPage
    ) {

        return true;
    }


    return false;
}


/* ============================================================
   GROUP ACTIVE HELPER
   ============================================================ */

function sidebar_group_is_open(
    array $item,
    string $currentPage
): bool {

    if (
        sidebar_item_is_active(
            $item,
            $currentPage
        )
    ) {

        return true;
    }


    if (
        empty(
            $item['children']
        ) ||
        !is_array(
            $item['children']
        )
    ) {

        return false;
    }


    foreach (
        $item['children']
        as $child
    ) {

        if (
            sidebar_item_is_active(
                $child,
                $currentPage
            )
        ) {

            return true;
        }
    }


    return false;
}


/* ============================================================
   URL BUILDER
   ============================================================ */

function sidebar_build_url(
    string $baseUrl,
    string $module,
    string $file
): string {

    /*
     * External URL
     */

    if (
        preg_match(
            '#^https?://#i',
            $file
        )
    ) {

        return $file;
    }


    /*
     * Root-relative application URL.
     */

    return
        rtrim(
            $baseUrl,
            '/'
        ) .
        '/' .
        trim(
            $module,
            '/'
        ) .
        '/' .
        ltrim(
            $file,
            '/'
        );
}

?>


<!-- ============================================================
     GLOBAL SIDEBAR
     ============================================================ -->

<aside
    class="sidebar"
    id="mainSidebar"
    aria-label="Main navigation"
>

    <button
        type="button"
        class="sidebar-close"
        id="sidebarClose"
        aria-label="Close navigation"
    >
        <i class="bi bi-x"></i>
    </button>

<!-- ========================================================
         MOBILE SIDEBAR PROFILE
         ======================================================== -->

    <div class="sidebar-profile">

        <?php if (
            $sidebar_avatar_url
        ): ?>

            <img
                src="<?php
                    echo htmlspecialchars(
                        $sidebar_avatar_url,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                ?>"
                alt="Profile"
                class="sidebar-profile-avatar"
            >

        <?php else: ?>

            <div
                class="sidebar-profile-avatar avatar-text"
                aria-hidden="true"
            >
                <?php
                    echo $sidebar_initials;
                ?>
            </div>

        <?php endif; ?>


        <div class="sidebar-profile-info">

            <span class="sidebar-profile-name">
                <?php
                    echo $sidebar_user_name;
                ?>
            </span>

            <span class="sidebar-profile-role">
                <?php
                    echo $sidebar_role_name;
                ?>
            </span>

        </div>

    </div>


    <!-- ========================================================
         MENU SECTIONS
         ======================================================== -->

    <?php foreach (
        $sections
        as $sectionTitle => $items
    ): ?>


        <?php if (
            trim(
                (string)
                $sectionTitle
            ) !== ''
        ): ?>

            <div class="sidebar-section">

                <?php
                    echo htmlspecialchars(
                        $sectionTitle,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                ?>

            </div>

        <?php endif; ?>


        <?php foreach (
            $items
            as $item
        ): ?>


            <?php

            $hasChildren =
                !empty(
                    $item['children']
                ) &&
                is_array(
                    $item['children']
                );


            $itemLabel =
                $item['label']
                ?? 'Menu';


            $itemIcon =
                $item['icon']
                ?? 'bi-circle';


            /* =================================================
               COLLAPSIBLE GROUP
               ================================================= */

            if ($hasChildren):


                $groupOpen =
                    sidebar_group_is_open(
                        $item,
                        $current_page
                    );

            ?>

                <div
                    class="sidebar-group<?php
                        echo $groupOpen
                            ? ' open'
                            : '';
                    ?>"
                >

                    <button
                        type="button"
                        class="sidebar-group-toggle"
                        aria-expanded="<?php
                            echo $groupOpen
                                ? 'true'
                                : 'false';
                        ?>"
                    >

                        <i
                            class="bi <?php
                                echo htmlspecialchars(
                                    $itemIcon,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                            ?> sidebar-icon"
                        ></i>


                        <span>

                            <?php
                                echo htmlspecialchars(
                                    $itemLabel,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                            ?>

                        </span>


                        <i
                            class="bi bi-chevron-down sidebar-caret"
                        ></i>

                    </button>


                    <div class="sidebar-submenu">


                        <?php foreach (
                            $item['children']
                            as $child
                        ): ?>


                            <?php

                            $childFile =
                                $child['file']
                                ?? '#';


                            $childLabel =
                                $child['label']
                                ?? 'Menu';


                            $childIcon =
                                $child['icon']
                                ?? 'bi-circle';


                            $childActive =
                                sidebar_item_is_active(
                                    $child,
                                    $current_page
                                );


                            $childUrl =
                                sidebar_build_url(
                                    $sidebar_base_url,
                                    $sidebar_base_module,
                                    $childFile
                                );

                            ?>


                            <a
                                href="<?php
                                    echo htmlspecialchars(
                                        $childUrl,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                ?>"
                                class="<?php
                                    echo $childActive
                                        ? 'active'
                                        : '';
                                ?>"
                                <?php
                                    echo $childActive
                                        ? 'aria-current="page"'
                                        : '';
                                ?>
                            >

                                <i
                                    class="bi <?php
                                        echo htmlspecialchars(
                                            $childIcon,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                    ?> sidebar-icon"
                                ></i>


                                <span>

                                    <?php
                                        echo htmlspecialchars(
                                            $childLabel,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                    ?>

                                </span>

                            </a>


                        <?php endforeach; ?>


                    </div>

                </div>


            <?php

            /* =================================================
               NORMAL MENU LINK
               ================================================= */

            else:


                $itemFile =
                    $item['file']
                    ?? '#';


                $itemActive =
                    sidebar_item_is_active(
                        $item,
                        $current_page
                    );


                $itemUrl =
                    sidebar_build_url(
                        $sidebar_base_url,
                        $sidebar_base_module,
                        $itemFile
                    );

            ?>


                <a
                    href="<?php
                        echo htmlspecialchars(
                            $itemUrl,
                            ENT_QUOTES,
                            'UTF-8'
                        );
                    ?>"
                    class="<?php
                        echo $itemActive
                            ? 'active'
                            : '';
                    ?>"
                    <?php
                        echo $itemActive
                            ? 'aria-current="page"'
                            : '';
                    ?>
                >

                    <i
                        class="bi <?php
                            echo htmlspecialchars(
                                $itemIcon,
                                ENT_QUOTES,
                                'UTF-8'
                            );
                        ?> sidebar-icon"
                    ></i>


                    <span>

                        <?php
                            echo htmlspecialchars(
                                $itemLabel,
                                ENT_QUOTES,
                                'UTF-8'
                            );
                        ?>

                    </span>

                </a>


            <?php endif; ?>


        <?php endforeach; ?>


    <?php endforeach; ?>


</aside>


<!-- ============================================================
     SUBMENU CONTROLLER
     ============================================================
     IMPORTANT:
     This controls ONLY collapsible submenu groups.
     Main sidebar drawer is controlled by:
     assets/js/main.js
     ============================================================ -->

<script>
(function () {

    'use strict';


    /* =========================================================
       SET INITIAL GROUP STATE
       ========================================================= */

    function setInitialGroupState() {

        document
            .querySelectorAll(
                '.sidebar-group'
            )
            .forEach(
                function (group) {

                    const toggle =
                        group.querySelector(
                            ':scope > .sidebar-group-toggle'
                        );


                    const submenu =
                        group.querySelector(
                            ':scope > .sidebar-submenu'
                        );


                    if (
                        !toggle ||
                        !submenu
                    ) {

                        return;
                    }


                    /*
                     * Automatically open parent
                     * when child page is active.
                     */

                    const activeChild =
                        submenu.querySelector(
                            'a.active'
                        );


                    if (activeChild) {

                        group.classList.add(
                            'open'
                        );

                        toggle.setAttribute(
                            'aria-expanded',
                            'true'
                        );

                        return;
                    }


                    /*
                     * Otherwise preserve the
                     * PHP-generated state.
                     */

                    const isOpen =
                        group.classList.contains(
                            'open'
                        );


                    toggle.setAttribute(
                        'aria-expanded',
                        isOpen
                            ? 'true'
                            : 'false'
                    );
                }
            );
    }


    /* =========================================================
       INITIALIZE GROUP BUTTONS
       ========================================================= */

    function initSidebarGroups() {

        const toggles =
            document.querySelectorAll(
                '.sidebar-group-toggle'
            );


        if (!toggles.length) {
            return;
        }


        toggles.forEach(
            function (toggle) {


                /*
                 * Prevent duplicate listeners.
                 */

                if (
                    toggle.dataset
                        .sidebarGroupReady === '1'
                ) {

                    return;
                }


                toggle.dataset
                    .sidebarGroupReady = '1';


                toggle.addEventListener(
                    'click',
                    function (event) {

                        event.preventDefault();

                        event.stopPropagation();


                        const group =
                            toggle.closest(
                                '.sidebar-group'
                            );


                        if (!group) {
                            return;
                        }


                        const submenu =
                            group.querySelector(
                                ':scope > .sidebar-submenu'
                            );


                        if (!submenu) {
                            return;
                        }


                        const willOpen =
                            !group.classList
                                .contains(
                                    'open'
                                );


                        group.classList.toggle(
                            'open',
                            willOpen
                        );


                        toggle.setAttribute(
                            'aria-expanded',
                            willOpen
                                ? 'true'
                                : 'false'
                        );
                    }
                );
            }
        );
    }


    /* =========================================================
       INITIALIZE
       ========================================================= */

    function initializeSidebarMenu() {

        setInitialGroupState();

        initSidebarGroups();
    }


    /* =========================================================
       START
       ========================================================= */

    if (
        document.readyState ===
        'loading'
    ) {

        document.addEventListener(
            'DOMContentLoaded',
            initializeSidebarMenu
        );

    } else {

        initializeSidebarMenu();
    }

})();
</script>
