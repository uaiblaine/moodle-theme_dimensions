# A parameter sent as a list reaches optional_param().
s/if \(is_array\(\$_POST\[\$name\] \?\? \$_GET\[\$name\] \?\? null\)\) \{/if (false) {/;
