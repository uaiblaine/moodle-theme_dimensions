# Ask core's visibility as the session's user: a visitor require_login() is about to log in as the guest is user id 0,
# whom accesslib refuses every capability under forcelogin, so every listed category is ghosted.
s/self::core_reader\(self::SCRIPT_CATEGORY\)\n(\s*)\) === null;/null\n$1) === null;/;
