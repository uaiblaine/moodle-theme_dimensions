# The earlier draft: validate the module's own context, whose require_login() lets an outsider in as a guest.
s/self::validate_context\(\\core\\context\\system::instance\(\)\);\n        if \(!page::guide_offered/self::validate_context(\\core\\context\\module::instance(\$cmid));\n        if (!page::guide_offered/;
