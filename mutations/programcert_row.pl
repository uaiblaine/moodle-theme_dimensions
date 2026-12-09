# A program with no certificate row is said to come with one.
s/if \(!\$DB->record_exists\(.tool_muprog_cert., /if (false \&\& !\$DB->record_exists('tool_muprog_cert', /;
