# muprog's own list of the user's allocations, which leaves out the archived ones.
s/foreach\ \(\\tool_muprog\\local\\allocation\:\:get_my_allocations\(\)\ as\ \$allocation\)\ \{/foreach (\$GLOBALS['DB']->get_records('tool_muprog_allocation', ['userid' => \$USER->id]) as \$allocation) {/;
