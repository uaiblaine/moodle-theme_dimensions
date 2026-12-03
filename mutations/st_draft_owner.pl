# Look a draft up in the area of whoever owns that item id, not the current user's.
s/\\context_user::instance\(\(int\) \$USER->id\)->id(?=, 'user', 'draft', \$this->itemid)/(int) \$GLOBALS['DB']->get_field('files', 'contextid', ['component' => 'user', 'filearea' => 'draft', 'itemid' => \$this->itemid], IGNORE_MULTIPLE)/;
