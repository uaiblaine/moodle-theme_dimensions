# Fold the plans page's empty search as a press takes its focus.
s/addEventListener\('blur', \(\) => afterPress\(\(\) => \{(.*?)\n    \}\)\);/addEventListener('blur', () => {$1\n    });/s;
