# The export names a chosen flavour by its id alone.
s/plaintext::format\(\$title, \\context_system::instance\(\)\) \. ' \(' \. \$flavourid \. '\)'/(string) \$flavourid/;
