<?php

/**
 * Start Tabs Navigation
 */
function tabs_start($id = "medisoftTabs")
{
    echo '<ul class="nav nav-tabs" id="' . $id . '" role="tablist">';
}

/**
 * Single Tab Button
 */
function tab_button($id, $label, $active = false)
{
    echo '
    <li class="nav-item" role="presentation">
        <button class="nav-link ' . ($active ? 'active' : '') . '"
                id="' . $id . '-tab"
                data-bs-toggle="tab"
                data-bs-target="#' . $id . '"
                type="button"
                role="tab"
                aria-controls="' . $id . '"
                aria-selected="' . ($active ? 'true' : 'false') . '">
            ' . $label . '
        </button>
    </li>';
}

/**
 * End Tabs Navigation
 */
function tabs_end()
{
    echo '</ul>';
}

/**
 * Start Tab Content Container
 */
function tabs_content_start($extraClass = "")
{
    echo '<div class="tab-content p-3 border border-top-0 bg-white shadow-sm ' . $extraClass . '">';
}

/**
 * Tab Pane With iframe
 */
function tab_pane_iframe($id, $src, $active = false, $height = "700px")
{
    echo '
    <div class="tab-pane fade ' . ($active ? 'show active' : '') . '"
         id="' . $id . '"
         role="tabpanel"
         aria-labelledby="' . $id . '-tab">
        <iframe class="w-100"
                style="height:' . $height . '; border:none;"
                src="' . $src . '">
        </iframe>
    </div>';
}

/**
 * Tab Pane With Direct Content (No iframe)
 */
function tab_pane_content($id, $content, $active = false)
{
    echo '
    <div class="tab-pane fade ' . ($active ? 'show active' : '') . '"
         id="' . $id . '"
         role="tabpanel"
         aria-labelledby="' . $id . '-tab">
         ' . $content . '
    </div>';
}

/**
 * End Tab Content Container
 */
function tabs_content_end()
{
    echo '</div>';
}