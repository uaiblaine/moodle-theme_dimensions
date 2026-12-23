# Leave the summary's box to the component's draw, which comes after the areas were fitted.
s/(ui\.summary\(st\.summary\);\s*\}\);\s*)fitSummary\(\);/$1/;
