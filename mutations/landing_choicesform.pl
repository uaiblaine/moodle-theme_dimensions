# The radios are always a form sending the chosen instance to apply.php, a fee instance included.
s/\$chooser\['choicesform'\] = count\(\$applications\) === count\(\$choices\);/\$chooser['choicesform'] = true;/;
