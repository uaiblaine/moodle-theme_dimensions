# Count a method whose enrolment window has closed.
s/if \(\$end > 0 && \$end < \$now\) \{\n            return null;/if (false) {\n            return null;/;
