# Drop the capability check of the one method every door calls: any signed-in user may then preview and apply.
s/require_capability\(self::CAPABILITY, \\context_system::instance\(\)\);/true;/;
