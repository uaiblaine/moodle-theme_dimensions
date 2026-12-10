# Expired keys are read newest first under the budget.
s/asort\(\$expiredat, SORT_NUMERIC\);/arsort(\$expiredat, SORT_NUMERIC);/;
