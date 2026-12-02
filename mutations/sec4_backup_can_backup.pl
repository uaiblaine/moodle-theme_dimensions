# Archive every theme picture row whoever backs up: a field the user may neither view nor edit travels.
s/if \(!\$handler->can_view\(\$field, \$courseid\) && !\$handler->can_edit\(\$field, \$courseid\)\) \{/if (false) {/;
