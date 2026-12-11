# The Trails' sentence for a step after a pending completion stops naming its date.
s/\$waiting = in_array\(\$step\['reason'\], \['step', 'set'\], true\) && !empty\(\$step\['opens'\]\);/\$waiting = false;/;
