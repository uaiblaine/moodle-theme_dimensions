# Open a course's popover on any bar of its activity, whatever trail it is in.
s/`\[data-trail=\"\$\{trailkey\}\"\] \[data-region=\"dim-cal-trailstep\"\]\[data-step=\"\$\{stepkey\}\"\]`/`[data-region=\"dim-cal-trailstep\"][data-step=\"\${stepkey}\"]`/;
