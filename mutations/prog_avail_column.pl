# A muprog without the draft column is not read.
s/\n\ \ \ \ \ \ \ \ \ \ \ \ \&\&\ \$DB\-\>get_manager\(\)\-\>field_exists\(\'tool_muprog_program\'\,\ \$column\)\;/;/;
