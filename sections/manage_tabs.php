<?php

function tabs_start($id = "medisoftTabs")
{
    echo '<ul class="nav nav-tabs" id="' . $id . '" role="tablist">';
}

function tab_button($id, $label, $url, $active = false)
{
    echo '
    <li class="nav-item" role="presentation">
        <button class="nav-link ' . ($active ? 'active' : '') . '"
                id="' . $id . '-tab"
                data-bs-toggle="tab"
                data-bs-target="#' . $id . '"
                data-url="' . $url . '"
                type="button"
                role="tab"
                aria-controls="' . $id . '"
                aria-selected="' . ($active ? 'true' : 'false') . '">
            ' . $label . '
        </button>
    </li>';
}

function tabs_end()
{
    echo '</ul>';
}

function tabs_content_start()
{
    echo '<div class="tab-content p-3 border border-top-0 bg-white shadow-sm">';
}

function tab_pane($id, $active = false)
{
    echo '
    <div class="tab-pane ' . ($active ? 'active' : '') . '"
         id="' . $id . '"
         role="tabpanel">
         <div class="text-center p-4">Loading...</div>
    </div>';
}

function tabs_content_end()
{
    echo '</div>';
}
