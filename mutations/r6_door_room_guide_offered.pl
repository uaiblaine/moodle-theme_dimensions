# The room service stops asking whether the site offers the Guide: a site that switched it off still answers the popover.
s/if \(!page::guide_offered\(\)\) \{\n            throw new refusal\(\);\n        \}\n        \$cmid = /if (false) {\n            throw new refusal();\n        }\n        \$cmid = /;
