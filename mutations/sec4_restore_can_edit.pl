# Attach a badge's file on restore whoever restores: a locked badge is set by who may not edit it.
s/if \(!\$handler->can_edit\(\$field, \$courseid\)\) \{/if (false) {/;
