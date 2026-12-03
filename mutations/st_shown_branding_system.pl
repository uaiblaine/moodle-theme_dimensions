# The preview names a branding row that maps to no category to a viewer without the system capability.
s/return has_capability\(\x27moodle\/category:manage\x27, \\context_system::instance\(\)\);/return true;/;
