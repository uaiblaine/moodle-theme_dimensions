# Under an activity the answer names its own columns as the whole choice, so the next change drops the others.
s/\$report->moduleid\(\) === 0 \? \$report->shown\(\)/true ? \$report->shown()/;
