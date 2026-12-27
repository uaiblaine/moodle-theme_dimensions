# Show the context bar's dark colour while the bar is off.
s/\$page->hide_if\('theme_dimensions\/' \. readingbar::SETTING_COLOUR_DARK,[^\n]*\n//;
