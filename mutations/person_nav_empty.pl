# Core's navigation with no control in it prints an empty panel.
s/return \$data->groupselector === '' && empty\(\$data->hasusers\) && empty\(\$data->hasmodules\)\n\s+\? ''\n\s+: /return /;
