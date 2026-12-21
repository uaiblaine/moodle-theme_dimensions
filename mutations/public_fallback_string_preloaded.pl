# Stop preloading the failure's sentence. The module then fetches it over the very network that may
# have failed, and a visitor gets the page load with nothing said.
s/array_merge\(\[self::STRING_FALLBACK\], array_values\(category_panel::LABELS\)\)/array_values(category_panel::LABELS)/;
