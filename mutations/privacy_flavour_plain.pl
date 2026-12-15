# The export carries the title HTML-escaped: a bare ampersand reads &amp; in a plain-text export.
s/plaintext::format\(\$title, \\context_system::instance\(\)\)/format_string(\$title, true, ['context' => \\context_system::instance()])/;
