# Replace the open area's cards under a press.
s#\n(?:\s*//[^\n]*)?\s*const press = pagePress\(\)\.over\(\);\n\s*if \(press\) \{\n\s*await press;\n\s*\}##;
