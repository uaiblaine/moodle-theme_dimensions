# Let the id win over the idnumber on /course/view.php, where core reads the idnumber first.
s/\} else if \(!empty\(\$idnumber\)\) \{/} else if (false) {/;
