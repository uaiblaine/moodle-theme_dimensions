# The module's own context is validated (core's require_login on its course and activity): without it a reader outside
# the course reads the room of any visible activity.
s/            self::validate_context\(\$cm->context\);\n//;
