# Redirect a session core's require_login() stops before it looks at the course.
s/if \(self::session_stops\(\)\) \{/if (false) {/;
